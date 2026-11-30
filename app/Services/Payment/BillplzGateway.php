<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\Payment\BillCreationRequest;
use App\DTOs\Payment\GatewayBillResult;
use App\DTOs\Payment\WebhookPayload;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class BillplzGateway implements PaymentGatewayInterface
{
    protected string $apiKey;

    protected string $collectionId;

    protected string $xSignatureKey;

    protected string $mode;

    protected string $baseUrl;

    protected int $timeout;

    protected int $retries;

    public function __construct(?array $config = null)
    {
        $cfg = $config ?? config('payment.gateways.billplz', []);

        $this->apiKey = (string) ($cfg['api_key'] ?? '');
        $this->collectionId = (string) ($cfg['collection_id'] ?? '');
        $this->xSignatureKey = (string) ($cfg['x_signature_key'] ?? '');
        $this->mode = (string) ($cfg['mode'] ?? 'sandbox');
        $this->timeout = (int) ($cfg['timeout_seconds'] ?? 15);
        $this->retries = (int) ($cfg['retry_attempts'] ?? 2);

        // Strict security guard against accidental live payment activation
        $strictMode = (bool) config('payment.strict_mode', true);
        if ($this->mode === 'live' && (! app()->environment('production') || ! config('payment.live_enabled', false)) && $strictMode) {
            throw new RuntimeException('SECURITY ERROR: Billplz live payment mode requires APP_ENV=production and PAYMENT_LIVE_ENABLED=true.');
        }

        $url = $this->mode === 'live'
            ? ($cfg['production_url'] ?? 'https://www.billplz.com/api/')
            : ($cfg['sandbox_url'] ?? 'https://www.billplz-sandbox.com/api/');

        $this->baseUrl = rtrim($url, '/').'/';
    }

    public function getProviderName(): string
    {
        return 'billplz';
    }

    public function getEnvironment(): string
    {
        return $this->mode === 'live' ? 'production' : 'sandbox';
    }

    public function createBill(BillCreationRequest $request): GatewayBillResult
    {
        if (empty($this->apiKey) || empty($this->collectionId)) {
            Log::error('Billplz credentials missing when attempting bill creation.');

            return GatewayBillResult::failure('Payment gateway is not properly configured.');
        }

        $payload = [
            'collection_id' => $this->collectionId,
            'email' => $request->email,
            'name' => $request->name,
            'amount' => $request->amountCents,
            'callback_url' => $request->callbackUrl,
            'description' => mb_substr($request->description, 0, 200),
        ];

        if (! empty($request->mobile)) {
            $payload['mobile'] = $request->mobile;
        }

        if (! empty($request->redirectUrl)) {
            $payload['redirect_url'] = $request->redirectUrl;
        }

        if (! empty($request->reference1Label) && ! empty($request->reference1)) {
            $payload['reference_1_label'] = mb_substr($request->reference1Label, 0, 20);
            $payload['reference_1'] = mb_substr($request->reference1, 0, 120);
        }

        if (! empty($request->reference2Label) && ! empty($request->reference2)) {
            $payload['reference_2_label'] = mb_substr($request->reference2Label, 0, 20);
            $payload['reference_2'] = mb_substr($request->reference2, 0, 120);
        }

        try {
            $response = Http::withBasicAuth($this->apiKey, '')
                ->timeout($this->timeout)
                ->retry($this->retries, 100, function ($exception) {
                    return $exception instanceof ConnectionException;
                })
                ->asForm()
                ->post($this->baseUrl.'v3/bills', $payload);

            if ($response->successful()) {
                $data = $response->json();
                $billId = (string) ($data['id'] ?? '');
                $url = (string) ($data['url'] ?? '');

                if (empty($billId) || empty($url)) {
                    return GatewayBillResult::failure('Gateway returned an incomplete bill response.', $data ?? []);
                }

                return GatewayBillResult::success($billId, $url, $data);
            }

            $status = $response->status();
            $errorJson = $response->json();
            $errorMsg = $errorJson['error']['message'] ?? $errorJson['message'] ?? 'Gateway rejected the bill creation request (HTTP '.$status.').';

            Log::warning('Billplz bill creation error', [
                'status' => $status,
                'error' => $errorMsg,
            ]);

            return GatewayBillResult::failure($errorMsg, $errorJson ?? []);
        } catch (\Throwable $e) {
            Log::error('Billplz connection failed during createBill', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return GatewayBillResult::failure('Unable to establish connection with payment gateway. Please try again.');
        }
    }

    public function getBillStatus(string $billId): GatewayBillResult
    {
        if (empty($this->apiKey)) {
            return GatewayBillResult::failure('Payment gateway is not properly configured.');
        }

        try {
            $response = Http::withBasicAuth($this->apiKey, '')
                ->timeout($this->timeout)
                ->get($this->baseUrl.'v3/bills/'.$billId);

            if ($response->successful()) {
                $data = $response->json();
                $url = (string) ($data['url'] ?? '');

                return GatewayBillResult::success($billId, $url, $data);
            }

            return GatewayBillResult::failure('Unable to retrieve bill status from gateway (HTTP '.$response->status().').', $response->json() ?? []);
        } catch (\Throwable $e) {
            Log::error('Billplz connection failed during getBillStatus', [
                'bill_id' => $billId,
                'exception' => get_class($e),
            ]);

            return GatewayBillResult::failure('Unable to query bill status from gateway.');
        }
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        if (empty($this->xSignatureKey)) {
            Log::error('Billplz X-Signature key is not configured; rejecting webhook.');

            return false;
        }

        $allData = $request->all();
        $providedSignature = $allData['x_signature'] ?? null;

        if (empty($providedSignature) || ! is_string($providedSignature)) {
            return false;
        }

        // Construct source string per official Billplz documentation:
        // 1. Exclude x_signature
        // 2. Combine key and value directly as key.value
        // 3. Sort alphabetically (case-insensitive)
        // 4. Join with pipe |
        unset($allData['x_signature']);

        $pairs = [];
        foreach ($allData as $k => $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $pairs[$k] = (string) $k.(string) $v;
        }

        uksort($pairs, 'strcasecmp');
        $sourceString = implode('|', $pairs);

        $expectedSignature = hash_hmac('sha256', $sourceString, $this->xSignatureKey);

        return hash_equals($expectedSignature, (string) $providedSignature);
    }

    public function verifyRedirectSignature(Request $request): bool
    {
        if (empty($this->xSignatureKey)) {
            return false;
        }

        $billplzData = $request->input('billplz');
        if (! is_array($billplzData)) {
            return false;
        }

        $providedSignature = $billplzData['x_signature'] ?? null;
        if (empty($providedSignature) || ! is_string($providedSignature)) {
            return false;
        }

        unset($billplzData['x_signature']);

        $pairs = [];
        foreach ($billplzData as $k => $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $pairs[$k] = (string) $k.(string) $v;
        }

        uksort($pairs, 'strcasecmp');
        $sourceString = implode('|', $pairs);

        $expectedSignature = hash_hmac('sha256', $sourceString, $this->xSignatureKey);

        return hash_equals($expectedSignature, (string) $providedSignature);
    }

    public function parseWebhookPayload(Request $request): WebhookPayload
    {
        $all = $request->all();

        $billId = (string) ($all['id'] ?? '');
        $isPaid = filter_var($all['paid'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $state = (string) ($all['state'] ?? 'due');
        $amountCents = (int) ($all['amount'] ?? 0);
        $paidAmountCents = (int) ($all['paid_amount'] ?? 0);
        $paidAt = $all['paid_at'] ?? null;
        $collectionId = (string) ($all['collection_id'] ?? '');
        $signature = (string) ($all['x_signature'] ?? '');

        return new WebhookPayload(
            billId: $billId,
            isPaid: $isPaid,
            state: $state,
            amountCents: $amountCents,
            paidAmountCents: $paidAmountCents,
            paidAt: $paidAt,
            collectionId: $collectionId,
            signature: $signature,
            raw: $all,
            transactionId: ! empty($all['transaction_id']) ? (string) $all['transaction_id'] : null
        );
    }
}

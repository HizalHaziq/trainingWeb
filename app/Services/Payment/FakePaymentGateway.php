<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\Payment\BillCreationRequest;
use App\DTOs\Payment\GatewayBillResult;
use App\DTOs\Payment\WebhookPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FakePaymentGateway implements PaymentGatewayInterface
{
    protected string $secretKey = 'test_signature_secret_key';

    protected array $bills = [];

    protected ?GatewayBillResult $nextBillResult = null;

    protected ?bool $signatureValidOverride = null;

    public function getProviderName(): string
    {
        return 'fake';
    }

    public function getEnvironment(): string
    {
        return 'sandbox';
    }

    public function setNextBillResult(GatewayBillResult $result): self
    {
        $this->nextBillResult = $result;

        return $this;
    }

    public function setSignatureValidOverride(?bool $valid): self
    {
        $this->signatureValidOverride = $valid;

        return $this;
    }

    public function createBill(BillCreationRequest $request): GatewayBillResult
    {
        if ($this->nextBillResult !== null) {
            $res = $this->nextBillResult;
            $this->nextBillResult = null;

            return $res;
        }

        $billId = 'BILL-'.Str::upper(Str::random(8));
        $url = 'https://www.billplz-sandbox.com/bills/'.$billId;

        $raw = [
            'id' => $billId,
            'collection_id' => 'fake_col_123',
            'paid' => false,
            'state' => 'due',
            'amount' => $request->amountCents,
            'paid_amount' => 0,
            'url' => $url,
            'email' => $request->email,
            'name' => $request->name,
        ];

        $this->bills[$billId] = $raw;

        return GatewayBillResult::success($billId, $url, $raw);
    }

    public function getBillStatus(string $billId): GatewayBillResult
    {
        if (isset($this->bills[$billId])) {
            $data = $this->bills[$billId];

            return GatewayBillResult::success($billId, $data['url'] ?? '', $data);
        }

        return GatewayBillResult::success($billId, 'https://www.billplz-sandbox.com/bills/'.$billId, [
            'id' => $billId,
            'paid' => true,
            'state' => 'paid',
            'amount' => 50000,
            'paid_amount' => 50000,
            'paid_at' => now()->toIso8601String(),
        ]);
    }

    public function markBillPaid(string $billId, int $paidAmountCents): void
    {
        if (isset($this->bills[$billId])) {
            $this->bills[$billId]['paid'] = true;
            $this->bills[$billId]['state'] = 'paid';
            $this->bills[$billId]['paid_amount'] = $paidAmountCents;
            $this->bills[$billId]['paid_at'] = now()->toIso8601String();
        }
    }

    public function generateSignedPayload(array $data, ?string $secret = null): array
    {
        $key = $secret ?? $this->secretKey;
        $filtered = array_filter($data, fn ($k) => $k !== 'x_signature', ARRAY_FILTER_USE_KEY);

        $pairs = [];
        foreach ($filtered as $k => $v) {
            $pairs[$k] = (string) $k.(string) $v;
        }
        uksort($pairs, 'strcasecmp');
        $source = implode('|', $pairs);

        $data['x_signature'] = hash_hmac('sha256', $source, $key);

        return $data;
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        if ($this->signatureValidOverride !== null) {
            return $this->signatureValidOverride;
        }

        $allData = $request->all();
        $provided = $allData['x_signature'] ?? null;
        if (empty($provided)) {
            return false;
        }

        unset($allData['x_signature']);
        $pairs = [];
        foreach ($allData as $k => $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $pairs[$k] = (string) $k.(string) $v;
        }
        uksort($pairs, 'strcasecmp');
        $source = implode('|', $pairs);

        $expected = hash_hmac('sha256', $source, $this->secretKey);

        return hash_equals($expected, (string) $provided);
    }

    public function verifyRedirectSignature(Request $request): bool
    {
        if ($this->signatureValidOverride !== null) {
            return $this->signatureValidOverride;
        }

        $billplz = $request->input('billplz');
        if (! is_array($billplz) || empty($billplz['x_signature'])) {
            return false;
        }

        $provided = $billplz['x_signature'];
        unset($billplz['x_signature']);

        $pairs = [];
        foreach ($billplz as $k => $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $pairs[$k] = (string) $k.(string) $v;
        }
        uksort($pairs, 'strcasecmp');
        $source = implode('|', $pairs);

        $expected = hash_hmac('sha256', $source, $this->secretKey);

        return hash_equals($expected, (string) $provided);
    }

    public function parseWebhookPayload(Request $request): WebhookPayload
    {
        $all = $request->all();

        return new WebhookPayload(
            billId: (string) ($all['id'] ?? ''),
            isPaid: filter_var($all['paid'] ?? false, FILTER_VALIDATE_BOOLEAN),
            state: (string) ($all['state'] ?? 'due'),
            amountCents: (int) ($all['amount'] ?? 0),
            paidAmountCents: (int) ($all['paid_amount'] ?? 0),
            paidAt: $all['paid_at'] ?? null,
            collectionId: (string) ($all['collection_id'] ?? ''),
            signature: (string) ($all['x_signature'] ?? ''),
            raw: $all,
            transactionId: ! empty($all['transaction_id']) ? (string) $all['transaction_id'] : null
        );
    }
}

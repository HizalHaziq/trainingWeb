<?php

namespace App\Http\Controllers;

use App\Services\Payment\PaymentWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function handleStripe(Request $request): JsonResponse
    {
        $result = PaymentWebhookService::processStripeCallback($request);

        return response()->json(['message' => $result['message']], $result['status']);
    }

    /**
     * Dedicated server-to-server webhook endpoint for Billplz callbacks.
     */
    public function handleBillplz(Request $request): JsonResponse
    {
        $result = PaymentWebhookService::processCallback($request);

        return response()->json([
            'status' => $result['status'] === 200 ? 'success' : 'error',
            'success' => $result['status'] === 200,
            'message' => $result['message'],
        ], $result['status']);
    }
}

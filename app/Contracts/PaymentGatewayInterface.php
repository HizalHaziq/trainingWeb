<?php

namespace App\Contracts;

use App\DTOs\Payment\BillCreationRequest;
use App\DTOs\Payment\GatewayBillResult;
use App\DTOs\Payment\WebhookPayload;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /**
     * Get the identifier name of the gateway provider.
     */
    public function getProviderName(): string;

    /**
     * Get the operational environment (sandbox, production, simulated).
     */
    public function getEnvironment(): string;

    /**
     * Create a bill / payment checkout with the provider.
     */
    public function createBill(BillCreationRequest $request): GatewayBillResult;

    /**
     * Fetch the live status of an existing bill.
     */
    public function getBillStatus(string $billId): GatewayBillResult;

    /**
     * Cryptographically verify an incoming server-to-server callback signature.
     */
    public function verifyWebhookSignature(Request $request): bool;

    /**
     * Cryptographically verify an incoming browser redirect signature.
     */
    public function verifyRedirectSignature(Request $request): bool;

    /**
     * Parse the incoming callback request into a standardized DTO.
     */
    public function parseWebhookPayload(Request $request): WebhookPayload;
}

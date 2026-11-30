<?php

namespace App\DTOs\Payment;

class GatewayBillResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $billId = null,
        public readonly ?string $url = null,
        public readonly ?string $state = null,
        public readonly bool $isPaid = false,
        public readonly int $paidAmountCents = 0,
        public readonly ?string $paidAt = null,
        public readonly ?string $errorMessage = null,
        public readonly array $rawResponse = [],
        public readonly ?string $checkoutSessionId = null,
        public readonly ?string $paymentIntentId = null,
    ) {}

    public static function success(string $billId, string $url, array $raw = []): self
    {
        return new self(
            successful: true,
            billId: $billId,
            url: $url,
            state: $raw['state'] ?? 'due',
            isPaid: (bool) ($raw['paid'] ?? false),
            paidAmountCents: (int) ($raw['paid_amount'] ?? 0),
            paidAt: $raw['paid_at'] ?? null,
            rawResponse: $raw
        );
    }

    public static function failure(string $errorMessage, array $raw = []): self
    {
        return new self(
            successful: false,
            errorMessage: $errorMessage,
            rawResponse: $raw
        );
    }
}

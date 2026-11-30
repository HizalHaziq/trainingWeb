<?php

namespace App\DTOs\Payment;

class WebhookPayload
{
    public function __construct(
        public readonly string $billId,
        public readonly bool $isPaid,
        public readonly string $state,
        public readonly int $amountCents,
        public readonly int $paidAmountCents,
        public readonly ?string $paidAt,
        public readonly ?string $collectionId,
        public readonly ?string $signature,
        public readonly array $raw,
        public readonly ?string $transactionId = null,
    ) {}
}

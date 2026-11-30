<?php

namespace App\DTOs\Payment;

class BillCreationRequest
{
    public function __construct(
        public readonly string $email,
        public readonly string $name,
        public readonly int $amountCents,
        public readonly string $callbackUrl,
        public readonly string $description,
        public readonly ?string $mobile = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $reference1Label = null,
        public readonly ?string $reference1 = null,
        public readonly ?string $reference2Label = null,
        public readonly ?string $reference2 = null,
        public readonly string $currency = 'MYR',
        public readonly int $quantity = 1,
        public readonly ?string $paymentReference = null,
        public readonly ?string $cancelUrl = null,
        public readonly ?int $providerExpiresAt = null,
        public readonly bool $collectBillingAddress = false,
    ) {}
}

<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;

class PaymentGatewayManager
{
    protected static ?PaymentGatewayInterface $customGateway = null;

    public static function setGateway(?PaymentGatewayInterface $gateway): void
    {
        self::$customGateway = $gateway;
    }

    public static function gateway(?string $provider = null): PaymentGatewayInterface
    {
        if (self::$customGateway !== null) {
            return self::$customGateway;
        }

        $provider = $provider ?? config('payment.default', 'billplz');

        return match ($provider) {
            'billplz' => new BillplzGateway,
            'stripe' => app(StripeGateway::class),
            'fake', 'simulated' => new FakePaymentGateway,
            default => new BillplzGateway,
        };
    }
}

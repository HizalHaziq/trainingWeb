<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(), 'provider' => 'simulated',
            'amount_cents' => 45000, 'currency' => 'MYR', 'status' => 'pending',
        ];
    }
}

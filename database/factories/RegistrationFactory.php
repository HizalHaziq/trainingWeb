<?php

namespace Database\Factories;

use App\Models\Registration;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Registration> */
class RegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'training_session_id' => TrainingSession::factory(),
            'total_cents' => 45000, 'seat_count' => 1, 'status' => 'pending',
            'terms_version' => 'test-fixture', 'terms_accepted_at' => now(), 'submitted_at' => now(),
        ];
    }
}

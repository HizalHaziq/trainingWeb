<?php

namespace Database\Factories;

use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Participant> */
class ParticipantFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'full_name' => 'Synthetic Participant', 'email' => 'participant@example.test'];
    }
}

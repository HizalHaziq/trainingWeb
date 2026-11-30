<?php

namespace Database\Factories;

use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Venue> */
class VenueFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Synthetic Training Centre', 'city' => 'Shah Alam', 'capacity' => 24];
    }
}

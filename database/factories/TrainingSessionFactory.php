<?php

namespace Database\Factories;

use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingSession> */
class TrainingSessionFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(14)->setTime(1, 0);

        return [
            'training_id' => Training::factory(), 'venue_id' => Venue::factory(),
            'starts_at' => $start, 'ends_at' => $start->copy()->addHours(8),
            'registration_deadline' => $start->copy()->subDays(2),
            'capacity' => 20, 'status' => 'scheduled',
        ];
    }
}

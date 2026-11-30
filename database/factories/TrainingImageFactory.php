<?php

namespace Database\Factories;

use App\Models\Training;
use App\Models\TrainingImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingImage>
 */
class TrainingImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'training_id' => Training::factory(),
            'path' => 'demo/workplace-training.webp',
            'alt_text' => fake()->sentence(),
            'sort_order' => 0,
        ];
    }
}

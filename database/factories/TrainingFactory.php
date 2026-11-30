<?php

namespace Database\Factories;

use App\Models\Training;
use App\Models\TrainingCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Training> */
class TrainingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'training_category_id' => TrainingCategory::factory(),
            'title' => 'Synthetic '.fake()->words(3, true),
            'slug' => 'synthetic-'.Str::lower(Str::random(16)),
            'short_description' => 'Fictional test programme.',
            'description' => '<p>Fictional training description for development and automated tests.</p>',
            'duration_minutes' => 480, 'fee_cents' => 45000,
            'default_capacity' => 20, 'status' => 'draft',
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => 'published', 'published_at' => now()]);
    }
}

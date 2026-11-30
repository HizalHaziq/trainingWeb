<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Banner> */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Synthetic training banner '.fake()->unique()->numerify('####'),
            'description' => 'Fictional banner description.', 'alt_text' => 'Synthetic training image',
            'image_path' => 'banners/synthetic.png', 'is_active' => true,
            'cta_label' => 'Explore programmes', 'cta_url' => '/trainings',
        ];
    }
}

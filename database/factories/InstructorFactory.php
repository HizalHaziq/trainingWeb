<?php

namespace Database\Factories;

use App\Models\Instructor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Instructor> */
class InstructorFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Synthetic Instructor', 'email' => 'instructor@example.test'];
    }
}

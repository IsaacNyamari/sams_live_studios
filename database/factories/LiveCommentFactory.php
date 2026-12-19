<?php

namespace Database\Factories;

use App\Models\LiveComment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LiveComment>
 */
class LiveCommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'body' => fake()->sentence(),
        ];
    }
}

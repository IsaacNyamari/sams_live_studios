<?php

namespace Database\Factories;

use App\Enums\BroadcastStatus;
use App\Models\LiveBroadcast;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LiveBroadcast>
 */
class LiveBroadcastFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'youtube_url' => 'https://www.youtube.com/watch?v=MZ-Qc1pu0dA',
            'status' => BroadcastStatus::Idle,
        ];
    }

    public function live(): static
    {
        return $this->state(fn () => ['status' => BroadcastStatus::Live, 'started_at' => now()]);
    }

    public function ended(): static
    {
        return $this->state(fn () => [
            'status' => BroadcastStatus::Ended,
            'started_at' => now()->subHour(),
            'ended_at' => now(),
        ]);
    }
}

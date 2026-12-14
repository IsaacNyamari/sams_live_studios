<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(3, 30))->setTime(fake()->numberBetween(8, 16), 0);

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+254 700 000 000',
            'service' => 'podcast',
            'venue' => null,
            'notes' => fake()->sentence(),
            'starts_at' => $start,
            'ends_at' => $start->addHours(2),
            'status' => BookingStatus::Pending,
            'source' => 'website',
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Confirmed]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Cancelled]);
    }

    /** Starts at the given local (studio timezone) time, e.g. "2026-12-20 10:00". */
    public function at(string $localStart, int $hours = 2): static
    {
        $start = now()->parse($localStart, (string) config('bookings.timezone'))->utc();

        return $this->state(fn () => ['starts_at' => $start, 'ends_at' => $start->addHours($hours)]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::instance(fake()->dateTimeBetween('now', '+2 weeks'))->setTime(fake()->numberBetween(8, 16), 0);

        return [
            'room_id' => Room::factory(),
            'starts_at' => $start,
            'ends_at' => $start->clone()->addHour(),
            'people' => fake()->numberBetween(1, 4),
            'is_private' => false,
        ];
    }

    public function private(): static
    {
        return $this->state(fn () => ['is_private' => true]);
    }
}

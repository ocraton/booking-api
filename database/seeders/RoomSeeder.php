<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Room::factory()->createMany([
            ['name' => 'Board Room', 'capacity' => 12],
            ['name' => 'Focus Room A', 'capacity' => 2],
            ['name' => 'Focus Room B', 'capacity' => 2],
            ['name' => 'Town Hall', 'capacity' => 50],
        ]);
    }
}

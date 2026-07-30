<?php

namespace App\Actions;

use App\Models\Booking;
use App\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

final class ListBookingsForRoomAction
{
    public function handle(Room $room, CarbonInterface $date): Collection
    {
        return Booking::query()->forRoom($room)->onDate($date)->orderBy('starts_at')->get();
    }
}

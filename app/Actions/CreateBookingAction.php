<?php

namespace App\Actions;

use App\Exceptions\RoomUnavailableException;
use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class CreateBookingAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Room $room, array $data): Booking
    {
        return DB::transaction(function () use ($room, $data) {
            $start = Carbon::parse($data['starts_at']);
            $end = Carbon::parse($data['ends_at']);
            $requestedIsPrivate = (bool) ($data['is_private'] ?? false);

            $overlapping = Booking::query()
                ->forRoom($room)
                ->overlapping($start, $end)
                ->lockForUpdate()
                ->get();

            if ($overlapping->contains('is_private', true)) {
                throw RoomUnavailableException::becauseRoomIsPrivatelyBooked($room);
            }

            if ($requestedIsPrivate && $overlapping->isNotEmpty()) {
                throw RoomUnavailableException::becauseOverlapExists($room);
            }

            $totalPeople = $overlapping->sum('people') + $data['people'];

            if ($totalPeople > $room->capacity) {
                throw RoomUnavailableException::becauseCapacityExceeded($room);
            }

            return Booking::create([
                'room_id' => $room->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'people' => $data['people'],
                'is_private' => $requestedIsPrivate,
            ]);
        });
    }
}

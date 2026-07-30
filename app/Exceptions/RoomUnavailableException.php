<?php

namespace App\Exceptions;

use App\Models\Room;
use RuntimeException;

final class RoomUnavailableException extends RuntimeException
{
    public static function becauseRoomIsPrivatelyBooked(Room $room): self
    {
        return new self("Room \"{$room->name}\" is privately booked for part of this time slot.");
    }

    public static function becauseOverlapExists(Room $room): self
    {
        return new self("Room \"{$room->name}\" is not fully free for the requested private booking.");
    }

    public static function becauseCapacityExceeded(Room $room): self
    {
        return new self("Room \"{$room->name}\" does not have enough remaining capacity for this time slot.");
    }
}

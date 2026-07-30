<?php

namespace App\Http\Controllers;

use App\Actions\CreateBookingAction;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

final class BookingController extends Controller
{
    public function __construct(
        private readonly CreateBookingAction $createBookingAction,
    ) {}

    public function store(StoreBookingRequest $request, Room $room): JsonResponse
    {
        $booking = $this->createBookingAction->handle($room, $request->validated());

        return BookingResource::make($booking)->response()->setStatusCode(201);
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\CreateBookingAction;
use App\Actions\ListBookingsForRoomAction;
use App\Http\Requests\ListRoomBookingsRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BookingController extends Controller
{
    public function __construct(
        private readonly CreateBookingAction $createBookingAction,
        private readonly ListBookingsForRoomAction $listBookingsForRoomAction,
    ) {}

    public function store(StoreBookingRequest $request, Room $room): JsonResponse
    {
        $booking = $this->createBookingAction->handle($room, $request->validated());

        return BookingResource::make($booking)->response()->setStatusCode(201);
    }

    public function index(ListRoomBookingsRequest $request, Room $room): AnonymousResourceCollection
    {
        $bookings = $this->listBookingsForRoomAction->handle($room, $request->date('date'));

        return BookingResource::collection($bookings);
    }
}

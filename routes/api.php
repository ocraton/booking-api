<?php

use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

Route::post('rooms/{room}/bookings', [BookingController::class, 'store'])->name('rooms.bookings.store');

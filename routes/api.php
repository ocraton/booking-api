<?php

use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

Route::post('rooms/{room}/bookings', [BookingController::class, 'store'])->name('rooms.bookings.store');
Route::get('rooms/{room}/bookings', [BookingController::class, 'index'])->name('rooms.bookings.index');

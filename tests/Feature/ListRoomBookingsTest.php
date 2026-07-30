<?php

use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;

test('ritorna tutte le prenotazioni della stanza nel giorno richiesto', function () {
    $room = Room::factory()->create();

    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00:00'),
    ]);
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 12:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 13:00:00'),
    ]);

    $response = $this->getJson("/api/rooms/{$room->id}/bookings?date=2026-08-03");

    $response->assertOk();
    $response->assertJsonCount(2, 'data');
});

test('esclude prenotazioni della stessa stanza in un giorno diverso', function () {
    $room = Room::factory()->create();

    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00:00'),
    ]);
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-04 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-04 11:00:00'),
    ]);

    $response = $this->getJson("/api/rooms/{$room->id}/bookings?date=2026-08-03");

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
});

test('esclude prenotazioni di un\'altra stanza nello stesso giorno', function () {
    $room = Room::factory()->create();
    $otherRoom = Room::factory()->create();

    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00:00'),
    ]);
    Booking::factory()->for($otherRoom)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00:00'),
    ]);

    $response = $this->getJson("/api/rooms/{$room->id}/bookings?date=2026-08-03");

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.room_id', $room->id);
});

test('i risultati sono ordinati per starts_at', function () {
    $room = Room::factory()->create();

    $later = Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 15:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 16:00:00'),
    ]);
    $earlier = Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 09:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 10:00:00'),
    ]);

    $response = $this->getJson("/api/rooms/{$room->id}/bookings?date=2026-08-03");

    $response->assertOk();
    $response->assertJsonPath('data.0.id', $earlier->id);
    $response->assertJsonPath('data.1.id', $later->id);
});

test('restituisce 422 quando il parametro date manca', function () {
    $room = Room::factory()->create();

    $response = $this->getJson("/api/rooms/{$room->id}/bookings");

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['date']);
});

test('restituisce 422 quando il parametro date non è nel formato Y-m-d', function () {
    $room = Room::factory()->create();

    $response = $this->getJson("/api/rooms/{$room->id}/bookings?date=03-08-2026");

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['date']);
});

<?php

use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;

test('crea una prenotazione sotto capacità', function () {
    $room = Room::factory()->create(['capacity' => 10]);

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:00:00',
        'ends_at' => '2026-08-03 11:00:00',
        'people' => 4,
    ]);

    $response->assertCreated();
    $response->assertJson([
        'data' => [
            'id' => 1,
            'room_id' => $room->id,
            'people' => 4,
            'is_private' => false,
        ],
    ]);
    $response->assertJsonStructure(['data' => ['id', 'room_id', 'starts_at', 'ends_at', 'people', 'is_private', 'created_at']]);

    $this->assertDatabaseHas('bookings', [
        'room_id' => $room->id,
        'people' => 4,
        'is_private' => false,
    ]);
});

test('due prenotazioni non private sovrapposte con somma persone entro capacità sono entrambe accettate', function () {
    $room = Room::factory()->create(['capacity' => 10]);

    $first = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:00:00',
        'ends_at' => '2026-08-03 11:00:00',
        'people' => 4,
    ]);
    $first->assertCreated();

    $second = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:30:00',
        'ends_at' => '2026-08-03 11:30:00',
        'people' => 5,
    ]);
    $second->assertCreated();

    expect(Booking::query()->forRoom($room)->count())->toBe(2);
});

test('rifiuta con 409 se la somma persone con le prenotazioni sovrapposte esistenti supera la capacità', function () {
    $room = Room::factory()->create(['capacity' => 10]);

    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00:00'),
        'people' => 7,
        'is_private' => false,
    ]);

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:30:00',
        'ends_at' => '2026-08-03 11:30:00',
        'people' => 4,
    ]);

    $response->assertStatus(409);
    expect(Booking::query()->forRoom($room)->count())->toBe(1);
});

test('rifiuta con 409 una singola prenotazione la cui people da sola supera la capacità senza overlap', function () {
    $room = Room::factory()->create(['capacity' => 5]);

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:00:00',
        'ends_at' => '2026-08-03 11:00:00',
        'people' => 6,
    ]);

    $response->assertStatus(409);
    expect(Booking::query()->forRoom($room)->count())->toBe(0);
});

test('rifiuta con 409 una nuova prenotazione privata se esiste già qualunque overlap anche sotto capacità', function () {
    $room = Room::factory()->create(['capacity' => 10]);

    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00:00'),
        'people' => 2,
        'is_private' => false,
    ]);

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:30:00',
        'ends_at' => '2026-08-03 11:30:00',
        'people' => 2,
        'is_private' => true,
    ]);

    $response->assertStatus(409);
    expect(Booking::query()->forRoom($room)->count())->toBe(1);
});

test('rifiuta con 409 una nuova prenotazione non privata che si sovrappone a una prenotazione privata esistente', function () {
    $room = Room::factory()->create(['capacity' => 10]);

    Booking::factory()->for($room)->private()->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00:00'),
        'people' => 2,
    ]);

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:30:00',
        'ends_at' => '2026-08-03 11:30:00',
        'people' => 2,
    ]);

    $response->assertStatus(409);
    expect(Booking::query()->forRoom($room)->count())->toBe(1);
});

test('accetta una prenotazione privata se lo slot è completamente libero', function () {
    $room = Room::factory()->create(['capacity' => 10]);

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:00:00',
        'ends_at' => '2026-08-03 11:00:00',
        'people' => 3,
        'is_private' => true,
    ]);

    $response->assertCreated();
    $response->assertJson(['data' => ['is_private' => true]]);
});

test('accetta due prenotazioni sulla stessa stanza che non si sovrappongono nel tempo', function () {
    $room = Room::factory()->create(['capacity' => 5]);

    $first = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 10:00:00',
        'ends_at' => '2026-08-03 11:00:00',
        'people' => 5,
    ]);
    $first->assertCreated();

    $second = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 11:00:00',
        'ends_at' => '2026-08-03 12:00:00',
        'people' => 5,
    ]);
    $second->assertCreated();

    expect(Booking::query()->forRoom($room)->count())->toBe(2);
});

test('restituisce 422 quando mancano starts_at, ends_at o people', function () {
    $room = Room::factory()->create();

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", []);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['starts_at', 'ends_at', 'people']);
});

test('restituisce 422 quando ends_at non è dopo starts_at', function () {
    $room = Room::factory()->create();

    $response = $this->postJson("/api/rooms/{$room->id}/bookings", [
        'starts_at' => '2026-08-03 11:00:00',
        'ends_at' => '2026-08-03 10:00:00',
        'people' => 2,
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['ends_at']);
});

test('restituisce 404 quando la room non esiste', function () {
    $response = $this->postJson('/api/rooms/999/bookings', [
        'starts_at' => '2026-08-03 10:00:00',
        'ends_at' => '2026-08-03 11:00:00',
        'people' => 2,
    ]);

    $response->assertStatus(404);
});

<?php

use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;

test('range completamente contenuto nella prenotazione esistente viene incluso', function () {
    $room = Room::factory()->create();
    $existing = Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 10:15'), Carbon::parse('2026-08-03 10:45'))
        ->get();

    expect($result->pluck('id')->all())->toBe([$existing->id]);
});

test('prenotazione esistente completamente contenuta nel range richiesto viene inclusa', function () {
    $room = Room::factory()->create();
    $existing = Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 09:00'), Carbon::parse('2026-08-03 12:00'))
        ->get();

    expect($result->pluck('id')->all())->toBe([$existing->id]);
});

test('overlap parziale solo alinizio del range viene incluso', function () {
    $room = Room::factory()->create();
    $existing = Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 10:30'), Carbon::parse('2026-08-03 12:00'))
        ->get();

    expect($result->pluck('id')->all())->toBe([$existing->id]);
});

test('overlap parziale solo alla fine del range viene incluso', function () {
    $room = Room::factory()->create();
    $existing = Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 09:00'), Carbon::parse('2026-08-03 10:30'))
        ->get();

    expect($result->pluck('id')->all())->toBe([$existing->id]);
});

test('prenotazione che finisce esattamente quando inizia il range viene esclusa', function () {
    $room = Room::factory()->create();
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 09:00'),
        'ends_at' => Carbon::parse('2026-08-03 10:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 10:00'), Carbon::parse('2026-08-03 11:00'))
        ->get();

    expect($result)->toBeEmpty();
});

test('prenotazione che inizia esattamente quando finisce il range viene esclusa', function () {
    $room = Room::factory()->create();
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 11:00'),
        'ends_at' => Carbon::parse('2026-08-03 12:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 10:00'), Carbon::parse('2026-08-03 11:00'))
        ->get();

    expect($result)->toBeEmpty();
});

test('prenotazione interamente prima del range viene esclusa', function () {
    $room = Room::factory()->create();
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 08:00'),
        'ends_at' => Carbon::parse('2026-08-03 09:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 10:00'), Carbon::parse('2026-08-03 11:00'))
        ->get();

    expect($result)->toBeEmpty();
});

test('prenotazione interamente dopo il range viene esclusa', function () {
    $room = Room::factory()->create();
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 12:00'),
        'ends_at' => Carbon::parse('2026-08-03 13:00'),
    ]);

    $result = Booking::query()
        ->overlapping(Carbon::parse('2026-08-03 10:00'), Carbon::parse('2026-08-03 11:00'))
        ->get();

    expect($result)->toBeEmpty();
});

test('forRoom esclude prenotazioni di unaltra stanza', function () {
    $roomA = Room::factory()->create();
    $roomB = Room::factory()->create();

    $bookingA = Booking::factory()->for($roomA)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00'),
    ]);
    Booking::factory()->for($roomB)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00'),
    ]);

    $result = Booking::query()
        ->forRoom($roomA)
        ->overlapping(Carbon::parse('2026-08-03 10:00'), Carbon::parse('2026-08-03 11:00'))
        ->get();

    expect($result->pluck('id')->all())->toBe([$bookingA->id]);
});

test('onDate include solo prenotazioni il cui starts_at cade nel giorno indicato', function () {
    $room = Room::factory()->create();
    $onDay = Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-03 10:00'),
        'ends_at' => Carbon::parse('2026-08-03 11:00'),
    ]);
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-02 10:00'),
        'ends_at' => Carbon::parse('2026-08-02 11:00'),
    ]);
    Booking::factory()->for($room)->create([
        'starts_at' => Carbon::parse('2026-08-04 10:00'),
        'ends_at' => Carbon::parse('2026-08-04 11:00'),
    ]);

    $result = Booking::query()->onDate(Carbon::parse('2026-08-03'))->get();

    expect($result->pluck('id')->all())->toBe([$onDay->id]);
});

<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

test('the event views use backend fields, holder routes, and WIB', function () {
    $this->withoutVite();
    Route::get('/holder/events', fn () => '')->name('holder.events.index');
    Route::get('/holder/events/{event}', fn () => '')->name('holder.events.show');
    Route::getRoutes()->refreshNameLookups();

    $event = new class extends Model
    {
        protected $casts = ['starts_at' => 'immutable_datetime'];
    };
    $event->forceFill([
        'id' => 42,
        'title' => 'Demo Concert',
        'venue' => 'Jakarta Hall',
        'description' => 'A demo concert.',
        'banner_path' => 'event-banners/example.webp',
        'starts_at' => '2027-01-15 12:00:00',
        'available_tickets' => 0,
    ]);

    $this->view('home', ['events' => collect([$event])])
        ->assertSee('Demo Concert')
        ->assertSee('Jakarta Hall')
        ->assertSee('19:00 WIB')
        ->assertSee('storage/event-banners/example.webp');

    $this->view('holder.events.index', ['events' => collect([$event])])
        ->assertSee('/holder/events/42')
        ->assertSee('No tickets remaining');

    $this->view('holder.events.show', ['event' => $event, 'availableCount' => 0, 'ownedCount' => 2])
        ->assertSee('No tickets remaining')
        ->assertSee('Your tickets');
});

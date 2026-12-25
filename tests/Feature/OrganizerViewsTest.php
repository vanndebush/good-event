<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

test('organizer form submits backend fields and displays validation errors', function () {
    $this->withoutVite();
    Route::get('/organizer/events', fn () => '')->name('organizer.events.index');
    Route::post('/organizer/events', fn () => '')->name('organizer.events.store');
    Route::getRoutes()->refreshNameLookups();

    $view = $this->withViewErrors(['banner' => 'The banner must not be greater than 2048 kilobytes.'])
        ->view('organizer.events.create');

    foreach (['title', 'description', 'venue', 'starts_date', 'starts_time', 'capacity', 'banner'] as $field) {
        $view->assertSee('name="'.$field.'"', false);
    }
    $view->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('Time (WIB)')
        ->assertSee('aria-describedby="banner-hint banner-error"', false)
        ->assertSee('The banner must not be greater than 2048 kilobytes.');
});

test('organizer views show backend ticket counts and convert the event schedule to WIB', function () {
    $this->withoutVite();
    foreach (['index', 'create', 'show'] as $action) {
        Route::get('/organizer/events/'.$action.'/{event?}', fn () => '')->name('organizer.events.'.$action);
    }
    Route::getRoutes()->refreshNameLookups();
    $event = new class extends Model {};
    $event->forceFill([
        'id' => 1, 'title' => 'Demo Concert', 'venue' => 'Jakarta Hall',
        'description' => 'Live acoustic showcase.', 'banner_path' => null,
        'starts_at' => CarbonImmutable::parse('2027-01-15 12:00 UTC'),
        'capacity' => 50, 'tickets_count' => 50,
    ]);

    $this->view('organizer.events.index', ['events' => collect([$event])])
        ->assertSee('Demo Concert')->assertSee('50 tickets issued');
    $this->view('organizer.events.show', [
        'event' => $event,
        'ticketCounts' => ['issued' => 50, 'available' => 44, 'claimed' => 4, 'used' => 2],
    ])->assertSee('19:00 WIB')->assertSee('Issued')->assertSee('Available')->assertSee('Claimed')->assertSee('Used');
});

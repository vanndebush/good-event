<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('the application navigation shows links for the signed-in role', function (string $role, array $labels) {
    foreach ([
        'organizer.events.index',
        'holder.events.index',
        'holder.tickets.index',
        'holder.transfers.index',
        'staff.scanner',
    ] as $name) {
        Route::get('/'.str_replace('.', '/', $name), fn () => '')->name($name);
    }
    Route::post('/logout', fn () => '')->name('logout');
    Route::getRoutes()->refreshNameLookups();

    $this->actingAs((new User)->forceFill(['role' => $role]));

    $navigation = $this->view('layouts.navigation');

    foreach ($labels as $label) {
        $navigation->assertSee($label);
    }
    foreach (array_diff(['My Events', 'Explore Events', 'My Tickets', 'Transfers', 'Scanner'], $labels) as $label) {
        $navigation->assertDontSee($label);
    }
    $navigation->assertSee('Log out')
        ->assertSee('method="POST" action="'.route('logout').'"', false)
        ->assertDontSee('Log in');
})->with([
    'organizer' => ['organizer', ['My Events', 'Scanner']],
    'holder' => ['holder', ['Explore Events', 'My Tickets', 'Transfers']],
    'staff' => ['staff', ['Scanner']],
]);

test('the guest layout renders the content of an authentication page', function () {
    $this->withoutVite();

    $view = $this->blade("@extends('layouts.guest') @section('content') <h1>Welcome back</h1> @endsection");

    $view->assertSee('GoodEvent')
        ->assertSee('Welcome back')
        ->assertSee('All rights reserved.')
        ->assertDontSee('Log out');
});

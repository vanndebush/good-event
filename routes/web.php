<?php

use App\Http\Controllers\PublicEventController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicEventController::class, 'home'])->name('home');
Route::get('/events', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{slug}', [PublicEventController::class, 'show'])->name('events.show');

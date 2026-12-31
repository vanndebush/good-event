<?php

use App\Enums\EventStatus;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Holder\TicketController;
use App\Http\Controllers\Holder\TicketTransferController;
use App\Http\Controllers\Organizer\EventController;
use App\Http\Controllers\PublicEventController;
use App\Http\Controllers\Staff\ScanController;
use App\Models\Event;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $events = Event::query()
        ->where('status', EventStatus::Published->value)
        ->where('starts_at', '>', now('UTC'))
        ->with('organizer')
        ->orderBy('starts_at')
        ->get();

    return view('home', compact('events'));
})->name('home');
Route::get('/events', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{slug}', [PublicEventController::class, 'show'])->name('events.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('role:organizer')->prefix('organizer')->name('organizer.')->group(function (): void {
        Route::get('/events', [EventController::class, 'index'])->name('events.index');
        Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
        Route::post('/events', [EventController::class, 'store'])->name('events.store');
        Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    });

    Route::middleware('role:holder')->prefix('holder')->name('holder.')->group(function (): void {
        Route::get('/events', [App\Http\Controllers\Holder\EventController::class, 'index'])->name('events.index');
        Route::get('/events/{event}', [App\Http\Controllers\Holder\EventController::class, 'show'])->name('events.show');
        Route::post('/events/{event}/claim', [App\Http\Controllers\Holder\EventController::class, 'claim'])->name('events.claim');

        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::get('/tickets/{ticket}/qr', [TicketController::class, 'qr'])->name('tickets.qr');
        Route::get('/tickets/{ticket}/qr-token', [TicketController::class, 'qrToken'])->name('tickets.qr-token');
        Route::get('/tickets/{ticket}/transfer', [TicketController::class, 'transfer'])->name('transfers.create');
        Route::post('/tickets/{ticket}/transfers', [TicketTransferController::class, 'store'])->name('transfers.store');

        Route::get('/transfers', [TicketTransferController::class, 'index'])->name('transfers.index');
        Route::get('/transfers/{transfer}', [TicketTransferController::class, 'show'])->name('transfers.show');
        Route::post('/transfers/{transfer}/accept', [TicketTransferController::class, 'accept'])->name('transfers.accept');
        Route::post('/transfers/{transfer}/cancel', [TicketTransferController::class, 'cancel'])->name('transfers.cancel');
    });

    Route::middleware('role:staff')->prefix('staff')->name('staff.')->group(function (): void {
        Route::get('/scanner', [ScanController::class, 'index'])->name('scanner');
        Route::post('/scan', [ScanController::class, 'scan'])->name('scan');
    });
});

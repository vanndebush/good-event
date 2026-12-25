<?php

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

test('transfer details show actions for the current participant and status', function (string $state, bool $incoming) {
    $this->withoutVite();
    $this->actingAs((new User)->forceFill(['id' => $incoming ? 2 : 1, 'role' => 'holder']));
    foreach (['index', 'show', 'accept', 'cancel'] as $action) {
        Route::any('/test/transfers/'.$action.'/{transfer?}', fn () => '')->name('holder.transfers.'.$action);
    }
    Route::get('/test/tickets/{ticket}', fn () => '')->name('holder.tickets.show');
    Route::getRoutes()->refreshNameLookups();

    $ticket = new class extends Model {};
    $ticket->forceFill(['id' => 42])->setRelation('event', (object) ['title' => 'Demo Concert']);
    $transfer = new class extends Model {};
    $transfer->forceFill([
        'id' => 1, 'ticket_id' => 42, 'sender_id' => 1, 'recipient_id' => 2,
        'status' => $state, 'expires_at' => CarbonImmutable::now()->addMinutes(5),
    ])->setRelation('ticket', $ticket)
        ->setRelation('sender', (object) ['name' => 'Holder A'])
        ->setRelation('recipient', (object) ['name' => 'Holder B']);

    $view = $this->withViewErrors([])->view('holder.transfers.show', ['transfer' => $transfer, 'remainingAttempts' => 2]);

    $view->assertSee('Holder A')->assertSee('Holder B');
    if ($state === 'pending' && $incoming) {
        $view->assertSee('name="transfer_code"', false)
            ->assertSee('2 attempts remaining.')
            ->assertDontSee('Cancel Transfer');
    } elseif ($state === 'pending') {
        $view->assertSee('Cancel Transfer')->assertDontSee('name="transfer_code"', false);
    } else {
        $view->assertDontSee('name="transfer_code"', false)->assertDontSee('Cancel Transfer');
    }
    if ($state === 'accepted' && $incoming) {
        $view->assertSee('View Ticket');
    }
    $this->view('holder.transfers.index', ['transfers' => collect([$transfer])])->assertSee('Demo Concert');
})->with([
    'incoming pending' => ['pending', true],
    'outgoing pending' => ['pending', false],
    'accepted' => ['accepted', true],
    'expired' => ['expired', true],
    'cancelled' => ['cancelled', true],
]);

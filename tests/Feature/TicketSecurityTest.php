<?php

use App\Enums\TicketStatus;
use App\Enums\TransferStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketTransfer;
use App\Models\User;
use App\Services\EventService;
use App\Services\QrTokenService;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    config(['ticketing.hmac_key' => 'kunci-uji-bukan-rahasia']);
    $this->organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $this->holder = User::factory()->create(['role' => UserRole::Holder]);
    $this->recipient = User::factory()->create(['role' => UserRole::Holder]);
    $this->staff = User::factory()->create(['role' => UserRole::Staff]);
    $this->event = app(EventService::class)->createEvent([
        'organizer_id' => $this->organizer->id,
        'title' => 'Security Event',
        'description' => 'Event for security tests.',
        'venue' => 'Test Venue',
        'starts_at' => now('UTC')->addDays(3),
        'capacity' => 2,
    ]);
});

function claimedTicket(): Ticket
{
    test()->actingAs(test()->holder)->post(route('holder.events.claim', test()->event));

    return Ticket::query()->where('owner_id', test()->holder->id)->firstOrFail();
}

it('does not re-sign a forged available ticket when it is claimed', function (): void {
    DB::table('tickets')->update(['signature' => str_repeat('0', 64)]);

    $this->actingAs($this->holder)
        ->post(route('holder.events.claim', $this->event))
        ->assertSessionHas('error');

    expect(Ticket::query()->whereNotNull('owner_id')->count())->toBe(0);
});

it('rejects a QR token signed with a different key', function (): void {
    $ticket = claimedTicket();
    config(['ticketing.hmac_key' => 'kunci-lain']);
    $parts = explode('|', 'qr.v1|'.$ticket->id.'|'.$ticket->event_id.'|'.$ticket->owner_id.'|1|'.(time() + 30).'|'.str_repeat('0', 32));
    $token = implode('|', $parts).'|'.hash_hmac('sha256', implode('|', $parts), 'kunci-lain');
    config(['ticketing.hmac_key' => 'kunci-uji-bukan-rahasia']);

    $this->actingAs($this->staff)
        ->postJson(route('staff.scan'), ['qr_token' => $token])
        ->assertJsonPath('code', 'INVALID_SIGNATURE');
});

it('rejects a ticket whose row was changed in the database', function (string $column, mixed $value): void {
    $ticket = claimedTicket();
    $token = app(QrTokenService::class)->issue($ticket)['qr_token'];
    DB::table('tickets')->where('id', $ticket->id)->update([$column => $value]);

    $this->actingAs($this->staff)
        ->postJson(route('staff.scan'), ['qr_token' => $token])
        ->assertJsonPath('code', 'DATA_TAMPERED');
})->with([
    'owner' => ['owner_id', 1],
    'status' => ['status', 'used'],
    'version' => ['ownership_version', 9],
]);

it('keeps holder pages available when a pending ticket was tampered with', function (): void {
    $ticket = claimedTicket();
    $id = $this->postJson(route('holder.transfers.store', $ticket), ['recipient_email' => $this->recipient->email])
        ->assertCreated()->json('transfer_id');
    DB::table('tickets')->where('id', $ticket->id)->update(['ownership_version' => 9]);
    $this->travel(6)->minutes();

    $this->actingAs($this->holder)->get(route('holder.tickets.index'))->assertOk();
    $this->actingAs($this->recipient)->get(route('holder.transfers.index'))->assertOk();
    expect(TicketTransfer::query()->find($id)->status)->toBe(TransferStatus::Expired);
});

it('shows the restored status on the first load after a transfer expires', function (): void {
    $ticket = claimedTicket();
    $this->postJson(route('holder.transfers.store', $ticket), ['recipient_email' => $this->recipient->email])->assertCreated();
    $this->travel(6)->minutes();

    $this->get(route('holder.tickets.index'))->assertDontSeeText('Transfer Pending');
    expect($ticket->fresh()->status)->toBe(TicketStatus::Active);
});

it('refuses claims after the event has started', function (): void {
    Event::query()->whereKey($this->event->id)->update(['starts_at' => now('UTC')->subHour()]);

    $this->actingAs($this->holder)
        ->post(route('holder.events.claim', $this->event))
        ->assertSessionHas('error');
});

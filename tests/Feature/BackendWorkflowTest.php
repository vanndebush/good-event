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
use App\Services\TicketSignatureService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['ticketing.hmac_key' => 'kunci-uji-bukan-rahasia']);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function createBackendTestEvent(User $organizer, int $capacity = 1): Event
{
    return app(EventService::class)->createEvent([
        'organizer_id' => $organizer->id,
        'title' => 'Test Event',
        'description' => 'Event for backend feature tests.',
        'venue' => 'Test Venue',
        'starts_at' => now('UTC')->addDays(3),
        'capacity' => $capacity,
    ]);
}

it('registers new accounts as holders regardless of submitted role', function (): void {
    $this->post('/register', [
        'name' => 'New Holder',
        'email' => 'NEW.HOLDER@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'organizer',
    ])->assertRedirect(route('holder.tickets.index'));

    $this->assertDatabaseHas('users', [
        'name' => 'New Holder',
        'email' => 'new.holder@example.com',
        'role' => UserRole::Holder->value,
    ]);
    $this->assertAuthenticated();
});

it('lets organizers and staff scan but rejects holders', function (): void {
    foreach ([UserRole::Organizer, UserRole::Staff] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get(route('staff.scanner'))->assertOk();
        $this->actingAs($user)->postJson(route('staff.scan'), ['qr_token' => 'invalid'])->assertOk()
            ->assertJsonPath('code', 'MALFORMED_QR');
    }

    $holder = User::factory()->create(['role' => UserRole::Holder]);
    $this->actingAs($holder)->get(route('staff.scanner'))->assertForbidden();
    $this->actingAs($holder)->postJson(route('staff.scan'), ['qr_token' => 'invalid'])->assertForbidden();
});

it('blocks holders from organizer routes', function (): void {
    $holder = User::factory()->create(['role' => UserRole::Holder]);

    $this->actingAs($holder)
        ->get('/organizer/events')
        ->assertForbidden();
});

it('uses one generic message for invalid login credentials', function (): void {
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $response = $this->from('/login')->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'invalid-password',
        ]);

        $response->assertRedirect('/login')->assertSessionHasErrors('email');
        expect(session('errors')->first('email'))->toBe('Invalid email or password.');
    }
});

it('limits holders to five claims per event', function (): void {
    $organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $holder = User::factory()->create(['role' => UserRole::Holder]);
    $event = createBackendTestEvent($organizer, 6);

    for ($claimNumber = 0; $claimNumber < 5; $claimNumber++) {
        $this->actingAs($holder)
            ->post(route('holder.events.claim', $event))
            ->assertRedirect(route('holder.tickets.index'));
    }

    $this->actingAs($holder)
        ->post(route('holder.events.claim', $event))
        ->assertSessionHas('error');

    expect(Ticket::query()->where('event_id', $event->id)->where('owner_id', $holder->id)->count())
        ->toBe(5);
});

it('issues rotating QR tokens and accepts each ticket only once', function (): void {
    $organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $holder = User::factory()->create(['role' => UserRole::Holder]);
    $otherHolder = User::factory()->create(['role' => UserRole::Holder]);
    $staff = User::factory()->create(['role' => UserRole::Staff]);
    $event = createBackendTestEvent($organizer);

    $this->actingAs($holder)->post(route('holder.events.claim', $event));
    $ticket = Ticket::query()->where('owner_id', $holder->id)->firstOrFail();

    $this->actingAs($otherHolder)
        ->getJson(route('holder.tickets.qr-token', $ticket))
        ->assertForbidden();

    $tokenResponse = $this->actingAs($holder)
        ->getJson(route('holder.tickets.qr-token', $ticket))
        ->assertOk();

    expect($tokenResponse->headers->get('Cache-Control'))->toContain('no-store');
    expect($tokenResponse->json())->toHaveKeys(['qr_token', 'expires_at', 'expires_in']);
    expect($tokenResponse->json('expires_in'))->toBe(30);

    $expiredQrToken = $tokenResponse->json('qr_token');
    $lastCharacter = substr($expiredQrToken, -1);
    $tamperedQrToken = substr($expiredQrToken, 0, -1).($lastCharacter === '0' ? '1' : '0');

    $this->actingAs($staff)
        ->postJson(route('staff.scan'), ['qr_token' => $tamperedQrToken])
        ->assertOk()
        ->assertJsonPath('code', 'INVALID_SIGNATURE')
        ->assertJsonPath('ticket', null);

    Carbon::setTestNow(now('UTC')->addSeconds(31));

    $this->actingAs($staff)
        ->postJson(route('staff.scan'), ['qr_token' => $expiredQrToken])
        ->assertOk()
        ->assertJsonPath('code', 'EXPIRED');

    $qrToken = $this->actingAs($holder)
        ->getJson(route('holder.tickets.qr-token', $ticket))
        ->assertOk()
        ->json('qr_token');

    $this->actingAs($staff)
        ->postJson(route('staff.scan'), ['qr_token' => $qrToken])
        ->assertOk()
        ->assertJsonPath('valid', true)
        ->assertJsonPath('code', 'VALID')
        ->assertJsonPath('ticket.id', $ticket->id);

    $this->actingAs($staff)
        ->postJson(route('staff.scan'), ['qr_token' => $qrToken])
        ->assertOk()
        ->assertJsonPath('valid', false)
        ->assertJsonPath('code', 'ALREADY_USED');

    expect($ticket->fresh()->status)->toBe(TicketStatus::Used);
});

it('transfers ticket ownership and invalidates the sender QR', function (): void {
    $organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $sender = User::factory()->create(['role' => UserRole::Holder]);
    $recipient = User::factory()->create(['role' => UserRole::Holder]);
    $staff = User::factory()->create(['role' => UserRole::Staff]);
    $event = createBackendTestEvent($organizer);

    $this->actingAs($sender)->post(route('holder.events.claim', $event));
    $ticket = Ticket::query()->where('owner_id', $sender->id)->firstOrFail();
    $oldQrToken = app(QrTokenService::class)->issue($ticket)['qr_token'];

    $transferResponse = $this->actingAs($sender)
        ->postJson(route('holder.transfers.store', $ticket), [
            'recipient_email' => $recipient->email,
        ])
        ->assertCreated();

    expect($transferResponse->headers->get('Cache-Control'))->toContain('no-store');
    expect($transferResponse->json())->toHaveKeys([
        'transfer_id',
        'transfer_code',
        'expires_at',
        'expires_in',
    ]);

    $transfer = TicketTransfer::query()->findOrFail($transferResponse->json('transfer_id'));
    expect($transfer->code_hash)->toBe(hash_hmac(
        'sha256',
        "transfer.v1|{$transfer->id}|{$transferResponse->json('transfer_code')}",
        'kunci-uji-bukan-rahasia'
    ));

    $this->actingAs($recipient)
        ->post(route('holder.transfers.accept', $transfer), [
            'transfer_code' => $transferResponse->json('transfer_code'),
        ])
        ->assertRedirect(route('holder.transfers.show', $transfer));

    expect($ticket->fresh()->owner_id)->toBe($recipient->id)
        ->and($ticket->fresh()->ownership_version)->toBe(2)
        ->and($ticket->fresh()->status)->toBe(TicketStatus::Active)
        ->and($transfer->fresh()->status)->toBe(TransferStatus::Accepted);

    $this->actingAs($staff)
        ->postJson(route('staff.scan'), ['qr_token' => $oldQrToken])
        ->assertOk()
        ->assertJsonPath('code', 'REVOKED');
});

it('persists incorrect transfer attempts and cancels after the third', function (): void {
    $organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $sender = User::factory()->create(['role' => UserRole::Holder]);
    $recipient = User::factory()->create(['role' => UserRole::Holder]);
    $event = createBackendTestEvent($organizer);

    $this->actingAs($sender)->post(route('holder.events.claim', $event));
    $ticket = Ticket::query()->where('owner_id', $sender->id)->firstOrFail();
    $response = $this->actingAs($sender)
        ->postJson(route('holder.transfers.store', $ticket), [
            'recipient_email' => $recipient->email,
        ])
        ->assertCreated();
    $transfer = TicketTransfer::query()->findOrFail($response->json('transfer_id'));
    $wrongCode = $response->json('transfer_code') === '000000' ? '000001' : '000000';

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->actingAs($recipient)
            ->post(route('holder.transfers.accept', $transfer), ['transfer_code' => $wrongCode])
            ->assertRedirect();
    }

    expect($transfer->fresh()->failed_attempts)->toBe(3)
        ->and($transfer->fresh()->status)->toBe(TransferStatus::Cancelled)
        ->and($ticket->fresh()->status)->toBe(TicketStatus::Active)
        ->and($ticket->fresh()->owner_id)->toBe($sender->id);
});

it('expires pending transfers and restores the sender ticket', function (): void {
    $organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $sender = User::factory()->create(['role' => UserRole::Holder]);
    $recipient = User::factory()->create(['role' => UserRole::Holder]);
    $event = createBackendTestEvent($organizer);

    $this->actingAs($sender)->post(route('holder.events.claim', $event));
    $ticket = Ticket::query()->where('owner_id', $sender->id)->firstOrFail();
    $created = $this->actingAs($sender)
        ->postJson(route('holder.transfers.store', $ticket), [
            'recipient_email' => $recipient->email,
        ])
        ->assertCreated();
    $transfer = TicketTransfer::query()->findOrFail($created->json('transfer_id'));

    Carbon::setTestNow(now('UTC')->addMinutes(6));

    $this->actingAs($recipient)
        ->post(route('holder.transfers.accept', $transfer), [
            'transfer_code' => $created->json('transfer_code'),
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'The transfer has expired.');

    expect($transfer->fresh()->status)->toBe(TransferStatus::Expired)
        ->and($ticket->fresh()->status)->toBe(TicketStatus::Active)
        ->and($ticket->fresh()->owner_id)->toBe($sender->id);
});

it('creates an event and exactly its capacity in available signed tickets', function (): void {
    $organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $startsAt = now('Asia/Jakarta')->addDays(3)->startOfMinute();

    $this->actingAs($organizer)
        ->post(route('organizer.events.store'), [
            'title' => 'Capacity Test Event',
            'description' => 'Event creation feature test.',
            'venue' => 'Test Venue',
            'starts_date' => $startsAt->format('Y-m-d'),
            'starts_time' => $startsAt->format('H:i'),
            'capacity' => 3,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Event created successfully.');

    $event = Event::query()->where('title', 'Capacity Test Event')->firstOrFail();

    expect($event->tickets()->count())->toBe(3)
        ->and($event->tickets()->where('status', TicketStatus::Available->value)->count())->toBe(3)
        ->and($event->starts_at->equalTo($startsAt->utc()))->toBeTrue();
});

it('signs tickets with the documented fingerprint and HMAC format', function (): void {
    $service = app(TicketSignatureService::class);
    $id = '01jfq3w8k2m4n6p8r0s2t4v6x8';
    $fingerprint = $service->fingerprintFor($id, 1, 2, TicketStatus::Active, 1);

    expect($fingerprint)->toBe('345e96269705ce0370b30d8df0490037975e52a4fc573758bd5ad86b44ebb5aa')
        ->and($service->signValues($id, 1, 2, TicketStatus::Active, 1))
        ->toBe('6a8231ea3527c6dc63387558e211df7ea4e4205ff01f2b7482de7723df89cfa8');
});

it('seeds the four demo roles and two events with signed tickets', function (): void {
    config(['ticketing.demo_password' => 'demo-password']);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(4)
        ->and(Event::query()->count())->toBe(2)
        ->and(Ticket::query()->count())->toBe(80)
        ->and(Ticket::query()->where('status', TicketStatus::Available->value)->count())->toBe(80);

    foreach (Ticket::query()->get() as $ticket) {
        expect(app(TicketSignatureService::class)->isValid($ticket))->toBeTrue();
    }
});

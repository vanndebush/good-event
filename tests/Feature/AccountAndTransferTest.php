<?php

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use App\Services\EventService;
use App\Services\QrTokenService;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => config(['ticketing.hmac_key' => 'kunci-uji-bukan-rahasia']));

function registrationData(string $role): array
{
    return [
        'name' => 'New User',
        'email' => 'new.user@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => $role,
    ];
}

function accountEvent(User $organizer): Event
{
    return app(EventService::class)->createEvent([
        'organizer_id' => $organizer->id,
        'title' => 'Account Event',
        'description' => 'Event for account tests.',
        'venue' => 'Test Venue',
        'starts_at' => now('UTC')->addDays(3),
        'capacity' => 1,
    ]);
}

it('registers holders and organizers with a hashed database password', function (string $role, string $route): void {
    $this->post('/register', registrationData($role))->assertRedirect(route($route));

    $user = User::query()->where('email', 'new.user@example.com')->firstOrFail();

    expect($user->role->value)->toBe($role)
        ->and($user->password)->not->toBe('password123')
        ->and(Hash::check('password123', $user->password))->toBeTrue();
})->with([
    'holder' => ['holder', 'holder.tickets.index'],
    'organizer' => ['organizer', 'organizer.events.index'],
]);

it('rejects staff and unknown roles at registration', function (string $role): void {
    $this->post('/register', registrationData($role))->assertSessionHasErrors('role');

    $this->assertDatabaseMissing('users', ['email' => 'new.user@example.com']);
})->with(['staff', 'admin', '']);

it('lets organizers scan only tickets for their own events', function (): void {
    $organizer = User::factory()->create(['role' => UserRole::Organizer]);
    $other = User::factory()->create(['role' => UserRole::Organizer]);
    $holder = User::factory()->create(['role' => UserRole::Holder]);
    $event = accountEvent($organizer);
    $this->actingAs($holder)->post(route('holder.events.claim', $event));
    $ticket = Ticket::query()->where('owner_id', $holder->id)->firstOrFail();
    $token = app(QrTokenService::class)->issue($ticket)['qr_token'];

    $this->actingAs($holder)->postJson(route('staff.scan'), ['qr_token' => $token])->assertForbidden();
    $this->actingAs($other)->postJson(route('staff.scan'), ['qr_token' => $token])
        ->assertJsonPath('code', 'WRONG_EVENT')
        ->assertJsonPath('ticket', null);
    $this->actingAs($organizer)->postJson(route('staff.scan'), ['qr_token' => $token])
        ->assertJsonPath('code', 'VALID');
});

it('reports the transfer status to its participants only', function (): void {
    $sender = User::factory()->create(['role' => UserRole::Holder]);
    $recipient = User::factory()->create(['role' => UserRole::Holder]);
    $stranger = User::factory()->create(['role' => UserRole::Holder]);
    $event = accountEvent(User::factory()->create(['role' => UserRole::Organizer]));
    $this->actingAs($sender)->post(route('holder.events.claim', $event));
    $ticket = Ticket::query()->where('owner_id', $sender->id)->firstOrFail();
    $transfer = $this->postJson(route('holder.transfers.store', $ticket), ['recipient_email' => $recipient->email])->json();
    $url = route('holder.transfers.status', $transfer['transfer_id']);

    $this->getJson($url)->assertOk()->assertExactJson(['status' => 'pending']);
    $this->actingAs($stranger)->getJson($url)->assertForbidden();
    $this->actingAs($recipient)->post(route('holder.transfers.accept', $transfer['transfer_id']), [
        'transfer_code' => $transfer['transfer_code'],
    ]);
    $this->actingAs($sender)->getJson($url)->assertExactJson(['status' => 'accepted']);
    $this->get(route('holder.transfers.show', $transfer['transfer_id']))->assertOk();
    $this->get(route('holder.tickets.show', $ticket))->assertRedirect(route('holder.transfers.show', $transfer['transfer_id']));
    $this->get(route('holder.tickets.qr', $ticket))->assertForbidden();
    $this->actingAs($stranger)->get(route('holder.tickets.show', $ticket))->assertForbidden();
});

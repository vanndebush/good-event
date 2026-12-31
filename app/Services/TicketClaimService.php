<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TicketClaimService
{
    public function __construct(private TicketSignatureService $ticketSignatureService) {}

    public function claim(User $holder, Event $event, int $quantity = 1): bool
    {
        return DB::transaction(function () use ($holder, $event, $quantity): bool {
            $lockedHolder = User::query()->whereKey($holder->id)->lockForUpdate()->firstOrFail();
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $ownedCount = Ticket::query()
                ->where('event_id', $lockedEvent->id)
                ->where('owner_id', $lockedHolder->id)
                ->count();

            if ($lockedEvent->status !== EventStatus::Published
                || $lockedEvent->starts_at->isPast()
                || $quantity < 1
                || $ownedCount + $quantity > (int) config('ticketing.max_tickets_per_event')) {
                return false;
            }

            $availableTickets = Ticket::query()
                ->where('event_id', $lockedEvent->id)
                ->where('status', TicketStatus::Available->value)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn (Ticket $ticket): bool => $this->ticketSignatureService->isValid($ticket))
                ->take($quantity);

            if ($availableTickets->count() !== $quantity) {
                return false;
            }

            foreach ($availableTickets as $ticket) {
                $newVersion = (int) $ticket->ownership_version + 1;
                $updated = Ticket::query()
                    ->whereKey($ticket->id)
                    ->where('status', TicketStatus::Available->value)
                    ->where('ownership_version', $ticket->ownership_version)
                    ->update([
                        'owner_id' => $lockedHolder->id,
                        'status' => TicketStatus::Active->value,
                        'ownership_version' => $newVersion,
                        'claimed_at' => now(),
                        'signature' => $this->ticketSignatureService->signValues(
                            $ticket->id,
                            (int) $ticket->event_id,
                            (int) $lockedHolder->id,
                            TicketStatus::Active,
                            $newVersion
                        ),
                        'updated_at' => now(),
                    ]);

                if ($updated !== 1) {
                    throw new RuntimeException('Ticket availability changed during purchase.');
                }
            }

            return true;
        });
    }
}

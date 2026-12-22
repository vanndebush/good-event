<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventService
{
    public function __construct(private TicketSignatureService $ticketSignatureService) {}

    /**
     * @param array{
     *     organizer_id: int,
     *     title: string,
     *     description: string,
     *     venue: string,
     *     starts_at: \DateTimeInterface,
     *     capacity: int,
     *     banner_path?: ?string
     * } $attributes
     */
    public function createEvent(array $attributes): Event
    {
        return DB::transaction(function () use ($attributes): Event {
            $event = Event::create([
                ...$attributes,
                'status' => EventStatus::Published,
            ]);

            $this->issueTickets($event);

            return $event;
        });
    }

    public function issueTickets(Event $event): void
    {
        for ($ticketNumber = 0; $ticketNumber < $event->capacity; $ticketNumber++) {
            $ticketId = strtolower((string) Str::ulid());

            $event->tickets()->create([
                'id' => $ticketId,
                'status' => TicketStatus::Available,
                'ownership_version' => 0,
                'signature' => $this->ticketSignatureService->signValues(
                    $ticketId,
                    (int) $event->id,
                    null,
                    TicketStatus::Available,
                    0
                ),
                'issued_at' => now(),
            ]);
        }
    }
}

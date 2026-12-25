<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use RuntimeException;

class TicketSignatureService
{
    public function fingerprintFor(
        string $id,
        int $eventId,
        ?int $ownerId,
        TicketStatus $status,
        int $ownershipVersion
    ): string {
        $data = implode('|', [
            'ticket.v1',
            $id,
            $eventId,
            $ownerId ?? 0,
            $status->value,
            $ownershipVersion,
        ]);

        return hash('sha256', $data);
    }

    public function signValues(
        string $id,
        int $eventId,
        ?int $ownerId,
        TicketStatus $status,
        int $ownershipVersion
    ): string {
        return hash_hmac(
            'sha256',
            $this->fingerprintFor($id, $eventId, $ownerId, $status, $ownershipVersion),
            $this->key()
        );
    }

    public function sign(Ticket $ticket): string
    {
        return $this->signValues(
            $ticket->id,
            (int) $ticket->event_id,
            $ticket->owner_id === null ? null : (int) $ticket->owner_id,
            $ticket->status,
            (int) $ticket->ownership_version
        );
    }

    public function isValid(Ticket $ticket): bool
    {
        return hash_equals($this->sign($ticket), $ticket->signature);
    }

    private function key(): string
    {
        $key = config('ticketing.hmac_key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('TICKET_HMAC_KEY is not configured.');
        }

        return $key;
    }
}

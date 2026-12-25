<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use RuntimeException;

class QrTokenService
{
    public function __construct(private TicketSignatureService $ticketSignatureService) {}

    /**
     * @return array{qr_token: string, expires_at: string, expires_in: int}
     */
    public function issue(Ticket $ticket): array
    {
        if (! $this->ticketSignatureService->isValid($ticket)) {
            throw new QrTokenException('DATA_TAMPERED', 'Ticket data integrity check failed.');
        }

        if ($ticket->status === TicketStatus::Used) {
            throw new QrTokenException('TICKET_USED', 'This ticket has already been used.');
        }

        if ($ticket->status === TicketStatus::TransferPending) {
            throw new QrTokenException('TRANSFER_PENDING', 'This ticket transfer is pending.');
        }

        if ($ticket->status !== TicketStatus::Active || $ticket->owner_id === null) {
            throw new QrTokenException('DATA_TAMPERED', 'Ticket is not in a scannable state.');
        }

        $ttl = (int) config('ticketing.qr_ttl_seconds');
        $expiresAt = now('UTC')->timestamp + $ttl;
        $payload = implode('|', [
            'qr.v1',
            $ticket->id,
            $ticket->event_id,
            $ticket->owner_id,
            $ticket->ownership_version,
            $expiresAt,
            bin2hex(random_bytes(16)),
        ]);
        $key = config('ticketing.hmac_key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('TICKET_HMAC_KEY is not configured.');
        }

        return [
            'qr_token' => $payload.'|'.hash_hmac('sha256', $payload, $key),
            'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $expiresAt),
            'expires_in' => $ttl,
        ];
    }
}

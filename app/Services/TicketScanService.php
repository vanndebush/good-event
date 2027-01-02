<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TicketScanService
{
    public function __construct(private TicketSignatureService $ticketSignatureService) {}

    /**
     * @return array{
     *     valid: bool,
     *     code: string,
     *     message: string,
     *     ticket: ?array{id: string, event_title: string, owner_name: string, used_at: ?string}
     * }
     */
    public function scan(string $token, User $staff): array
    {
        $pattern = '/^qr\.v1\|([0-9a-hjkmnp-tv-z]{26})\|([0-9]+)\|([0-9]+)\|([0-9]+)\|([0-9]+)\|([a-f0-9]{32})\|([a-f0-9]{64})$/';

        if (preg_match($pattern, $token, $matches) !== 1) {
            return $this->result(false, 'MALFORMED_QR', 'QR token format is invalid.');
        }

        [, $ticketId, $eventId, $ownerId, $ownershipVersion, $expiresAt, $nonce, $tag] = $matches;
        $payload = substr($token, 0, strrpos($token, '|'));
        $key = config('ticketing.hmac_key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('TICKET_HMAC_KEY is not configured.');
        }

        if (! hash_equals(hash_hmac('sha256', $payload, $key), $tag)) {
            return $this->result(false, 'INVALID_SIGNATURE', 'QR token signature is invalid.');
        }

        $ticket = Ticket::query()->with(['event', 'owner'])->find($ticketId);

        if ($ticket === null) {
            return $this->result(false, 'NOT_FOUND', 'Ticket was not found.');
        }

        if ($staff->role === UserRole::Organizer && $ticket->event->organizer_id !== $staff->id) {
            return $this->result(false, 'WRONG_EVENT', 'This ticket belongs to another organizer\'s event.');
        }

        if (! $this->ticketSignatureService->isValid($ticket)) {
            return $this->result(false, 'DATA_TAMPERED', 'Ticket data integrity check failed.', $ticket);
        }

        if ($ticket->status === TicketStatus::Used) {
            return $this->result(false, 'ALREADY_USED', 'This ticket has already been used.', $ticket);
        }

        if ((int) $ticket->event_id !== (int) $eventId
            || (int) ($ticket->owner_id ?? 0) !== (int) $ownerId
            || (int) $ticket->ownership_version !== (int) $ownershipVersion) {
            return $this->result(false, 'REVOKED', 'This QR token is no longer valid.', $ticket);
        }

        if ($ticket->status === TicketStatus::TransferPending) {
            return $this->result(false, 'TRANSFER_PENDING', 'This ticket transfer is pending.', $ticket);
        }

        if ((int) $expiresAt <= now('UTC')->timestamp) {
            return $this->result(false, 'EXPIRED', 'QR token has expired.', $ticket);
        }

        $usedAt = now('UTC');
        $newSignature = $this->ticketSignatureService->signValues(
            $ticket->id,
            (int) $ticket->event_id,
            (int) $ticket->owner_id,
            TicketStatus::Used,
            (int) $ticket->ownership_version
        );

        $updated = DB::transaction(fn (): int => Ticket::query()
            ->whereKey($ticket->id)
            ->where('status', TicketStatus::Active->value)
            ->where('owner_id', $ownerId)
            ->where('ownership_version', $ownershipVersion)
            ->update([
                'status' => TicketStatus::Used->value,
                'used_at' => $usedAt,
                'scanned_by' => $staff->id,
                'signature' => $newSignature,
                'updated_at' => $usedAt,
            ]));

        if ($updated !== 1) {
            return $this->result(false, 'ALREADY_USED', 'This ticket has already been used.', $ticket);
        }

        return [
            'valid' => true,
            'code' => 'VALID',
            'message' => 'Ticket is valid. Admission granted.',
            'ticket' => [
                'id' => $ticket->id,
                'event_title' => $ticket->event->title,
                'owner_name' => $ticket->owner->name,
                'used_at' => $usedAt->toISOString(),
            ],
        ];
    }

    /**
     * @return array{
     *     valid: bool,
     *     code: string,
     *     message: string,
     *     ticket: ?array{id: string, event_title: string, owner_name: string, used_at: ?string}
     * }
     */
    private function result(bool $valid, string $code, string $message, ?Ticket $ticket = null): array
    {
        return [
            'valid' => $valid,
            'code' => $code,
            'message' => $message,
            'ticket' => $ticket === null ? null : [
                'id' => $ticket->id,
                'event_title' => $ticket->event->title,
                'owner_name' => $ticket->owner?->name ?? '',
                'used_at' => $ticket->used_at?->toISOString(),
            ],
        ];
    }
}

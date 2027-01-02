<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\TransferStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\TicketTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TicketTransferService
{
    public function __construct(private TicketSignatureService $ticketSignatureService) {}

    /**
     * @return array{transfer: TicketTransfer, transfer_code: string}
     */
    public function start(Ticket $ticket, User $sender, User $recipient): array
    {
        if ($ticket->owner_id !== $sender->id) {
            abort(403);
        }

        $this->expireForTicket($ticket);

        return DB::transaction(function () use ($ticket, $sender, $recipient): array {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->owner_id !== $sender->id) {
                abort(403);
            }

            if ($recipient->role !== UserRole::Holder || $recipient->is($sender)) {
                throw ValidationException::withMessages([
                    'recipient_email' => 'Choose another holder as the recipient.',
                ]);
            }

            if (Ticket::query()
                ->where('event_id', $lockedTicket->event_id)
                ->where('owner_id', $recipient->id)
                ->count() >= config('ticketing.max_tickets_per_event')) {
                throw ValidationException::withMessages([
                    'recipient_email' => 'The recipient already has the maximum number of tickets for this event.',
                ]);
            }

            if ($lockedTicket->status !== TicketStatus::Active
                || $lockedTicket->transfers()->where('status', TransferStatus::Pending->value)->exists()) {
                throw ValidationException::withMessages([
                    'recipient_email' => 'This ticket cannot be transferred right now.',
                ]);
            }

            if (! $this->ticketSignatureService->isValid($lockedTicket)) {
                throw ValidationException::withMessages([
                    'recipient_email' => 'Ticket data integrity check failed.',
                ]);
            }

            $transferId = Str::lower((string) Str::ulid());
            $transferCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $key = config('ticketing.hmac_key');

            if (! is_string($key) || $key === '') {
                throw new RuntimeException('TICKET_HMAC_KEY is not configured.');
            }

            $transfer = TicketTransfer::create([
                'id' => $transferId,
                'ticket_id' => $lockedTicket->id,
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'code_hash' => hash_hmac('sha256', "transfer.v1|{$transferId}|{$transferCode}", $key),
                'status' => TransferStatus::Pending,
                'failed_attempts' => 0,
                'expires_at' => now('UTC')->addMinutes((int) config('ticketing.transfer_ttl_minutes')),
            ]);

            $updated = Ticket::query()
                ->whereKey($lockedTicket->id)
                ->where('owner_id', $sender->id)
                ->where('status', TicketStatus::Active->value)
                ->where('ownership_version', $lockedTicket->ownership_version)
                ->update([
                    'status' => TicketStatus::TransferPending->value,
                    'signature' => $this->ticketSignatureService->signValues(
                        $lockedTicket->id,
                        (int) $lockedTicket->event_id,
                        (int) $sender->id,
                        TicketStatus::TransferPending,
                        (int) $lockedTicket->ownership_version
                    ),
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'recipient_email' => 'This ticket cannot be transferred right now.',
                ]);
            }

            return ['transfer' => $transfer, 'transfer_code' => $transferCode];
        });
    }

    public function expireForTicket(Ticket $ticket): void
    {
        $pendingTransfers = TicketTransfer::query()
            ->where('ticket_id', $ticket->id)
            ->where('status', TransferStatus::Pending->value)
            ->where('expires_at', '<=', now('UTC'))
            ->get();

        foreach ($pendingTransfers as $transfer) {
            $this->expireIfNeeded($transfer);
        }
    }

    public function expireIfNeeded(TicketTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer): void {
            $lockedTransfer = TicketTransfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->first();

            if ($lockedTransfer === null
                || $lockedTransfer->status !== TransferStatus::Pending
                || $lockedTransfer->expires_at->isFuture()) {
                return;
            }

            $this->restoreSenderTicket($lockedTransfer);
            $lockedTransfer->update([
                'status' => TransferStatus::Expired,
                'resolved_at' => now('UTC'),
            ]);
        });
    }

    public function accept(TicketTransfer $transfer, User $recipient, string $transferCode): string
    {
        if ($transfer->recipient_id !== $recipient->id) {
            abort(403);
        }

        $this->expireIfNeeded($transfer);

        return DB::transaction(function () use ($transfer, $recipient, $transferCode): string {
            $lockedTransfer = TicketTransfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransfer->status !== TransferStatus::Pending) {
                return $lockedTransfer->status === TransferStatus::Expired ? 'expired' : 'resolved';
            }

            if ($lockedTransfer->expires_at->lessThanOrEqualTo(now('UTC'))) {
                $this->restoreSenderTicket($lockedTransfer);
                $lockedTransfer->update([
                    'status' => TransferStatus::Expired,
                    'resolved_at' => now('UTC'),
                ]);

                return 'expired';
            }

            $key = config('ticketing.hmac_key');

            if (! is_string($key) || $key === '') {
                throw new RuntimeException('TICKET_HMAC_KEY is not configured.');
            }

            $expectedHash = hash_hmac(
                'sha256',
                "transfer.v1|{$lockedTransfer->id}|{$transferCode}",
                $key
            );

            if (! hash_equals($lockedTransfer->code_hash, $expectedHash)) {
                $attempts = (int) $lockedTransfer->failed_attempts + 1;
                $maxAttempts = (int) config('ticketing.transfer_max_attempts');

                if ($attempts >= $maxAttempts) {
                    $this->restoreSenderTicket($lockedTransfer);
                    $lockedTransfer->update([
                        'status' => TransferStatus::Cancelled,
                        'failed_attempts' => $attempts,
                        'resolved_at' => now('UTC'),
                    ]);

                    return 'cancelled';
                }

                $lockedTransfer->update(['failed_attempts' => $attempts]);

                return 'wrong';
            }

            $lockedTicket = Ticket::query()
                ->whereKey($lockedTransfer->ticket_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($recipient->role !== UserRole::Holder
                || Ticket::query()
                    ->where('event_id', $lockedTicket->event_id)
                    ->where('owner_id', $recipient->id)
                    ->count() >= config('ticketing.max_tickets_per_event')) {
                return 'limit';
            }

            if (! $this->ticketSignatureService->isValid($lockedTicket)) {
                Log::warning('Tampered ticket during transfer.', ['ticket_id' => $lockedTicket->id]);

                return 'conflict';
            }

            $newVersion = (int) $lockedTicket->ownership_version + 1;
            $updated = Ticket::query()
                ->whereKey($lockedTicket->id)
                ->where('owner_id', $lockedTransfer->sender_id)
                ->where('status', TicketStatus::TransferPending->value)
                ->where('ownership_version', $lockedTicket->ownership_version)
                ->update([
                    'owner_id' => $recipient->id,
                    'status' => TicketStatus::Active->value,
                    'ownership_version' => $newVersion,
                    'signature' => $this->ticketSignatureService->signValues(
                        $lockedTicket->id,
                        (int) $lockedTicket->event_id,
                        (int) $recipient->id,
                        TicketStatus::Active,
                        $newVersion
                    ),
                    'updated_at' => now('UTC'),
                ]);

            if ($updated !== 1) {
                return 'conflict';
            }

            $lockedTransfer->update([
                'status' => TransferStatus::Accepted,
                'resolved_at' => now('UTC'),
            ]);

            return 'accepted';
        });
    }

    public function cancel(TicketTransfer $transfer, User $sender): bool
    {
        if ($transfer->sender_id !== $sender->id) {
            abort(403);
        }

        $this->expireIfNeeded($transfer);

        return DB::transaction(function () use ($transfer): bool {
            $lockedTransfer = TicketTransfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransfer->status !== TransferStatus::Pending) {
                return false;
            }

            $this->restoreSenderTicket($lockedTransfer);
            $lockedTransfer->update([
                'status' => TransferStatus::Cancelled,
                'resolved_at' => now('UTC'),
            ]);

            return true;
        });
    }

    private function restoreSenderTicket(TicketTransfer $transfer): void
    {
        $ticket = Ticket::query()->whereKey($transfer->ticket_id)->lockForUpdate()->firstOrFail();

        if (! $this->ticketSignatureService->isValid($ticket)) {
            Log::warning('Tampered ticket left unrestored.', ['ticket_id' => $ticket->id]);

            return;
        }

        $updated = Ticket::query()
            ->whereKey($ticket->id)
            ->where('owner_id', $transfer->sender_id)
            ->where('status', TicketStatus::TransferPending->value)
            ->where('ownership_version', $ticket->ownership_version)
            ->update([
                'status' => TicketStatus::Active->value,
                'signature' => $this->ticketSignatureService->signValues(
                    $ticket->id,
                    (int) $ticket->event_id,
                    (int) $transfer->sender_id,
                    TicketStatus::Active,
                    (int) $ticket->ownership_version
                ),
                'updated_at' => now('UTC'),
            ]);

        if ($updated !== 1) {
            throw new RuntimeException('Unable to restore the ticket after resolving its transfer.');
        }
    }
}

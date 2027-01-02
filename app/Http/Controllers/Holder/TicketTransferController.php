<?php

namespace App\Http\Controllers\Holder;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptTicketTransferRequest;
use App\Http\Requests\StartTicketTransferRequest;
use App\Models\Ticket;
use App\Models\TicketTransfer;
use App\Models\User;
use App\Services\TicketTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TicketTransferController extends Controller
{
    public function index(TicketTransferService $transferService): View
    {
        $transfers = TicketTransfer::query()
            ->where(function ($query): void {
                $query->where('sender_id', auth()->id())
                    ->orWhere('recipient_id', auth()->id());
            })
            ->with(['ticket.event', 'sender', 'recipient'])
            ->latest()
            ->get();

        foreach ($transfers as $transfer) {
            $transferService->expireIfNeeded($transfer);
            $transfer->refresh();
        }

        return view('holder.transfers.index', compact('transfers'));
    }

    public function show(TicketTransfer $transfer, TicketTransferService $transferService): View
    {
        $this->authorizeParticipant($transfer);
        $transferService->expireIfNeeded($transfer);
        $transfer->refresh()->load(['ticket.event', 'sender', 'recipient']);

        $remainingAttempts = max(
            0,
            (int) config('ticketing.transfer_max_attempts') - (int) $transfer->failed_attempts
        );

        return view('holder.transfers.show', compact('transfer', 'remainingAttempts'));
    }

    public function status(TicketTransfer $transfer, TicketTransferService $transferService): JsonResponse
    {
        $this->authorizeParticipant($transfer);
        $transferService->expireIfNeeded($transfer);

        return response()
            ->json(['status' => $transfer->refresh()->status->value])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(
        StartTicketTransferRequest $request,
        Ticket $ticket,
        TicketTransferService $transferService
    ): JsonResponse {
        abort_unless($ticket->owner_id === auth()->id(), 403);

        $recipient = User::query()
            ->where('email', $request->validated('recipient_email'))
            ->firstOrFail();
        $result = $transferService->start($ticket, auth()->user(), $recipient);
        $expiresIn = (int) config('ticketing.transfer_ttl_minutes') * 60;

        return response()->json([
            'transfer_id' => $result['transfer']->id,
            'transfer_code' => $result['transfer_code'],
            'expires_at' => $result['transfer']->expires_at->utc()->format('Y-m-d\TH:i:s\Z'),
            'expires_in' => $expiresIn,
        ], 201)->header('Cache-Control', 'no-store, private');
    }

    public function accept(
        AcceptTicketTransferRequest $request,
        TicketTransfer $transfer,
        TicketTransferService $transferService
    ): RedirectResponse {
        $result = $transferService->accept(
            $transfer,
            auth()->user(),
            $request->validated('transfer_code')
        );

        if ($result === 'accepted') {
            return redirect()
                ->route('holder.transfers.show', $transfer)
                ->with('success', 'Ticket transfer accepted.');
        }

        $message = match ($result) {
            'wrong' => 'The transfer code is incorrect.',
            'cancelled' => 'Too many incorrect codes. The transfer was cancelled.',
            'expired' => 'The transfer has expired.',
            'limit' => 'You already have the maximum number of tickets for this event.',
            default => 'This transfer is no longer available.',
        };

        return back()->with('error', $message);
    }

    public function cancel(
        TicketTransfer $transfer,
        TicketTransferService $transferService
    ): RedirectResponse {
        $cancelled = $transferService->cancel($transfer, auth()->user());

        return back()->with(
            $cancelled ? 'success' : 'error',
            $cancelled ? 'Ticket transfer cancelled.' : 'This transfer is no longer pending.'
        );
    }

    private function authorizeParticipant(TicketTransfer $transfer): void
    {
        abort_unless(
            $transfer->sender_id === auth()->id() || $transfer->recipient_id === auth()->id(),
            403
        );
    }
}

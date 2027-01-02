<?php

namespace App\Http\Controllers\Holder;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\QrTokenException;
use App\Services\QrTokenService;
use App\Services\TicketTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(TicketTransferService $transferService): View
    {
        $tickets = Ticket::query()
            ->where('owner_id', auth()->id())
            ->with('event')
            ->latest('claimed_at')
            ->get();

        foreach ($tickets as $ticket) {
            $transferService->expireForTicket($ticket);
            $ticket->refresh();
        }

        return view('holder.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket, TicketTransferService $transferService): View|RedirectResponse
    {
        if ($ticket->owner_id !== auth()->id()) {
            $sentTransfer = $ticket->transfers()
                ->where('sender_id', auth()->id())
                ->where('status', 'accepted')
                ->latest()
                ->first();

            if ($sentTransfer !== null) {
                return redirect()->route('holder.transfers.show', $sentTransfer);
            }
        }

        $this->authorizeOwner($ticket);
        $transferService->expireForTicket($ticket);
        $ticket->refresh()->load('event');

        $pendingTransfer = $ticket->transfers()
            ->where('status', 'pending')
            ->latest()
            ->first();

        return view('holder.tickets.show', compact('ticket', 'pendingTransfer'));
    }

    public function qr(Ticket $ticket, TicketTransferService $transferService): View
    {
        $this->authorizeOwner($ticket);
        $transferService->expireForTicket($ticket);
        $ticket->refresh();

        return view('holder.tickets.qr', compact('ticket'));
    }

    public function qrToken(
        Ticket $ticket,
        TicketTransferService $transferService,
        QrTokenService $qrTokenService
    ): JsonResponse {
        $this->authorizeOwner($ticket);
        $transferService->expireForTicket($ticket);
        $ticket->refresh();

        try {
            $response = response()->json($qrTokenService->issue($ticket));
        } catch (QrTokenException $exception) {
            $response = response()->json([
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
            ], 409);
        }

        return $response->header('Cache-Control', 'no-store, private');
    }

    public function transfer(Ticket $ticket, TicketTransferService $transferService): View
    {
        $this->authorizeOwner($ticket);
        $transferService->expireForTicket($ticket);
        $ticket->refresh()->load('event');

        abort_unless($ticket->status === TicketStatus::Active, 409);

        return view('holder.transfers.create', compact('ticket'));
    }

    private function authorizeOwner(Ticket $ticket): void
    {
        abort_unless($ticket->owner_id === auth()->id(), 403);
    }
}

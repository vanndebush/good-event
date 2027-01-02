<?php

namespace App\Http\Controllers\Holder;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use App\Services\TicketClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->where('status', EventStatus::Published->value)
            ->where('starts_at', '>', now('UTC'))
            ->with('organizer')
            ->withCount([
                'tickets as available_tickets' => fn ($query) => $query
                    ->where('status', TicketStatus::Available->value),
            ])
            ->orderBy('starts_at')
            ->get();

        return view('holder.events.index', compact('events'));
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === EventStatus::Published, 404);

        $availableCount = Ticket::query()
            ->where('event_id', $event->id)
            ->where('status', TicketStatus::Available->value)
            ->count();
        $ownedCount = Ticket::query()
            ->where('event_id', $event->id)
            ->where('owner_id', auth()->id())
            ->count();
        $event->load('organizer');

        return view('holder.events.show', compact('event', 'availableCount', 'ownedCount'));
    }

    public function claim(Request $request, Event $event, TicketClaimService $ticketClaimService): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.config('ticketing.max_tickets_per_event')],
        ]);
        $quantity = (int) ($validated['quantity'] ?? 1);

        if (! $ticketClaimService->claim(auth()->user(), $event, $quantity)) {
            return back()->with('error', 'Not enough tickets remain, or this quantity exceeds your 5-ticket limit.');
        }

        return redirect()
            ->route('holder.tickets.index')
            ->with('success', $quantity === 1 ? 'Ticket claimed successfully.' : "$quantity tickets claimed successfully.");
    }
}

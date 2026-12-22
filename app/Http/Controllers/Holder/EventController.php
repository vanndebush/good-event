<?php

namespace App\Http\Controllers\Holder;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use App\Services\TicketClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->where('status', EventStatus::Published->value)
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

    public function claim(Event $event, TicketClaimService $ticketClaimService): RedirectResponse
    {
        if (! $ticketClaimService->claim(auth()->user(), $event)) {
            return back()->with('error', 'No tickets remaining or ticket limit reached.');
        }

        return redirect()
            ->route('holder.tickets.index')
            ->with('success', 'Ticket claimed successfully.');
    }
}

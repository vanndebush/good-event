<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->where('organizer_id', auth()->id())
            ->withCount('tickets')
            ->latest()
            ->get();

        return view('organizer.events.index', compact('events'));
    }

    public function create(): View
    {
        return view('organizer.events.create');
    }

    public function show(Event $event): View
    {
        abort_unless($event->organizer_id === auth()->id(), 403);

        $event->loadCount([
            'tickets as issued' => fn ($query) => $query,
            'tickets as available' => fn ($query) => $query->where('status', TicketStatus::Available->value),
            'tickets as claimed' => fn ($query) => $query->whereIn('status', [
                TicketStatus::Active->value,
                TicketStatus::TransferPending->value,
            ]),
            'tickets as used' => fn ($query) => $query->where('status', TicketStatus::Used->value),
        ]);

        $ticketCounts = [
            'issued' => (int) $event->issued,
            'available' => (int) $event->available,
            'claimed' => (int) $event->claimed,
            'used' => (int) $event->used,
        ];

        return view('organizer.events.show', compact('event', 'ticketCounts'));
    }

    public function store(StoreEventRequest $request, EventService $eventService): RedirectResponse
    {
        $validated = $request->validated();
        $startsAt = Carbon::createFromFormat(
            '!Y-m-d H:i',
            $validated['starts_date'].' '.$validated['starts_time'],
            'Asia/Jakarta'
        )->utc();
        $bannerPath = $request->file('banner')?->store('event-banners', 'public');

        $event = $eventService->createEvent([
            'organizer_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'venue' => $validated['venue'],
            'starts_at' => $startsAt,
            'capacity' => (int) $validated['capacity'],
            'banner_path' => $bannerPath,
        ]);

        return redirect()
            ->route('organizer.events.show', $event)
            ->with('success', 'Event created successfully.');
    }
}

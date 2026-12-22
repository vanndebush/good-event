@extends('layouts.app')

@section('title', 'My Tickets — GoodEvent')

@section('content')
    <div class="site-container py-10 sm:py-14">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="page-title">My Tickets</h1>
            <a href="{{ route('holder.events.index') }}" class="btn btn-secondary">Explore Events <span aria-hidden="true">&rarr;</span></a>
        </div>

        @if (session('success'))
            <p role="status" class="mt-5 rounded-lg bg-cream p-3 text-sm font-semibold">{{ session('success') }}</p>
        @endif

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($tickets as $ticket)
                <article class="card interactive-card flex flex-col">
                    <div class="flex flex-1 flex-col items-start gap-3 border-t-4 border-coral p-5 sm:p-6">
                        <x-ticket-status :status="$ticket->status" />
                        <h2 class="text-xl font-bold">{{ $ticket->event->title }}</h2>
                        <p class="text-sm text-muted">{{ $ticket->event->venue }}</p>
                        <p class="text-sm text-muted">{{ $ticket->event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB</p>
                    </div>
                    <div class="space-y-4 border-t border-dashed border-line bg-page p-5 sm:px-6">
                        <p class="break-all font-mono text-xs text-muted">Ticket {{ $ticket->id }}</p>
                        <a href="{{ route('holder.tickets.show', $ticket) }}" class="btn btn-secondary w-full"
                            aria-label="View ticket for {{ $ticket->event->title }}">View Ticket <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </article>
            @empty
                <div class="card space-y-4 bg-cream p-6 sm:col-span-2 lg:col-span-3">
                    <p>You do not have any tickets yet.</p>
                    <a href="{{ route('holder.events.index') }}" class="btn btn-primary">Explore Events</a>
                </div>
            @endforelse
        </div>
    </div>
@endsection

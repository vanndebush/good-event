@extends('layouts.app')

@section('title', 'My Tickets — GoodEvent')

@section('content')
    <div class="site-container py-10 sm:py-14">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-5xl">My Tickets</h1>

        @if (session('success'))
            <p role="status" class="mt-5 rounded-lg bg-cream p-3 text-sm font-semibold">{{ session('success') }}</p>
        @endif

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($tickets as $ticket)
                <article class="card flex flex-col items-start gap-3 p-5">
                    <x-ticket-status :status="$ticket->status" />
                    <h2 class="text-xl font-bold">{{ $ticket->event->title }}</h2>
                    <p class="text-sm text-muted">{{ $ticket->event->venue }}</p>
                    <p class="text-sm text-muted">{{ $ticket->event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB</p>
                    <a href="{{ route('holder.tickets.show', $ticket) }}" class="btn btn-secondary mt-auto"
                        aria-label="View ticket for {{ $ticket->event->title }}">View Ticket</a>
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

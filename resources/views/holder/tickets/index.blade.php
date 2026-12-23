@extends('layouts.app')

@section('title', 'My Tickets — GoodEvent')

@section('content')
    <div class="site-container py-10 sm:py-14">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="page-title">My Tickets</h1>
        </div>

        @if (session('success'))
            <p role="status" class="mt-5 rounded-lg bg-cream p-3 text-sm font-semibold">{{ session('success') }}</p>
        @endif

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($tickets as $ticket)
                <article class="card interactive-card flex flex-col">
                    @if ($ticket->event->banner_path)
                        <img src="{{ asset('storage/'.$ticket->event->banner_path) }}" alt="" loading="lazy" class="aspect-video w-full object-cover">
                    @endif
                    <div class="flex flex-1 flex-col items-start gap-3 border-t-4 border-coral p-5 sm:p-6">
                        <x-ticket-status :status="$ticket->status" />
                        <h2 class="text-xl font-bold">{{ $ticket->event->title }}</h2>
                        <p class="text-sm text-muted">{{ $ticket->event->venue }}</p>
                        <p class="text-sm text-muted">{{ $ticket->event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB</p>
                    </div>
                    <div class="space-y-4 border-t border-dashed border-line bg-page p-5 sm:px-6">
                        <p class="break-all font-mono text-xs text-muted">Ticket reference: {{ $ticket->id }}</p>
                        <a href="{{ route('holder.tickets.show', $ticket) }}" class="btn btn-secondary w-full"
                            aria-label="View ticket for {{ $ticket->event->title }}">View Ticket</a>
                    </div>
                </article>
            @empty
                <div class="card flex min-h-64 flex-col items-center justify-center bg-cream px-6 py-12 text-center sm:col-span-2 lg:col-span-3">
                    <h2 class="text-2xl font-extrabold tracking-tight text-navy sm:text-3xl">You do not have any tickets yet.</h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-muted sm:text-base">Browse events and get your first ticket.</p>
                    <a href="{{ route('holder.events.index') }}" class="btn btn-primary mt-6">Explore Events</a>
                </div>
            @endforelse
        </div>
    </div>
@endsection

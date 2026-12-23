@extends('layouts.app')

@section('title', $event->title.' — GoodEvent')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-muted">
            <a href="{{ route('holder.events.index') }}" class="font-semibold hover:text-navy hover:underline">Explore Events</a>
            <span aria-hidden="true">/</span>
            <span class="truncate text-navy" aria-current="page">{{ $event->title }}</span>
        </nav>

        <article class="mt-6 grid items-start gap-6 {{ $event->banner_path ? 'lg:grid-cols-[3fr_2fr]' : '' }}">
            @if ($event->banner_path)
                <img src="{{ asset('storage/'.$event->banner_path) }}" alt="" class="card aspect-video w-full object-cover">
            @endif

            <div class="space-y-5">
                <h1 class="page-title">{{ $event->title }}</h1>
                <p class="max-w-prose whitespace-pre-line text-muted">{{ $event->description }}</p>

                <dl class="grid gap-4 rounded-xl bg-cream p-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-bold">Date and time</dt>
                        <dd class="text-muted">
                            <time datetime="{{ $event->starts_at->toIso8601String() }}">
                                {{ $event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB
                            </time>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-bold">Venue</dt>
                        <dd class="text-muted">{{ $event->venue }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-bold">Availability</dt>
                        <dd>{{ $availableCount > 0 ? $availableCount.' available' : 'No tickets remaining' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-bold">Your tickets</dt>
                        <dd>{{ $ownedCount }}</dd>
                    </div>
                </dl>

                @if (session('error'))
                    <p role="alert" class="rounded-lg bg-danger-surface p-3 text-sm text-danger">{{ session('error') }}</p>
                @endif

                @if ($availableCount > 0 && $ownedCount < config('ticketing.max_tickets_per_event', 5))
                    <form method="POST" action="{{ route('holder.events.claim', $event) }}" data-claim-form>
                        @csrf
                        <button type="submit" class="btn btn-primary">Buy Ticket</button>
                    </form>
                @elseif ($availableCount > 0)
                    <p class="text-sm font-semibold text-muted">You have reached the ticket limit for this event.</p>
                @endif
            </div>
        </article>
    </div>
@endsection

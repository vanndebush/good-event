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
                @if (session('errors')?->has('quantity'))
                    <p role="alert" class="rounded-lg bg-danger-surface p-3 text-sm text-danger">{{ session('errors')->first('quantity') }}</p>
                @endif

                @if ($availableCount > 0 && $ownedCount < config('ticketing.max_tickets_per_event', 5))
                    @php($maxQuantity = min($availableCount, (int) config('ticketing.max_tickets_per_event', 5) - $ownedCount))
                    <form method="POST" action="{{ route('holder.events.claim', $event) }}" data-claim-form class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label for="ticket-quantity" class="mb-1 block text-sm font-bold">Number of tickets</label>
                            <div class="relative">
                                <select id="ticket-quantity" name="quantity" class="field min-w-32 appearance-none pr-10" required>
                                    @for ($quantity = 1; $quantity <= $maxQuantity; $quantity++)
                                        <option value="{{ $quantity }}" @selected((int) old('quantity', 1) === $quantity)>{{ $quantity }}</option>
                                    @endfor
                                </select>
                                <svg aria-hidden="true" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-navy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Claim Tickets</button>
                        <p class="w-full text-sm text-muted">You can hold up to 5 tickets for this event.</p>
                    </form>
                @elseif ($availableCount > 0)
                    <p class="text-sm font-semibold text-muted">You have reached the ticket limit for this event.</p>
                @endif
            </div>
        </article>
    </div>
@endsection

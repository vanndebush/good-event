@extends('layouts.app')

@section('content')
    @php
        $role = auth()->user()?->role?->value;
        $eventLink = fn ($event) => in_array($role, [null, 'holder'], true)
            ? route('holder.events.show', $event)
            : null;
    @endphp

    <section class="border-b border-line bg-cream py-12 sm:py-16">
        <div class="site-container text-center">
            <div class="mx-auto max-w-2xl">
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-balance sm:text-6xl">Find events worth showing up for<span class="text-coral">.</span></h1>
                <p class="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">Find upcoming events and explore their dates and venues.</p>
            </div>
        </div>
    </section>

    <section id="upcoming-events" class="site-container scroll-mt-4 py-12" aria-labelledby="upcoming-heading">
        @if (($pendingIncomingTransfersCount ?? 0) > 0 && Route::has('holder.transfers.index'))
            <div role="status" class="card mb-8 flex flex-wrap items-center gap-4 border-coral/40 bg-cream p-4 sm:p-5">
                <div aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-coral text-xl font-bold text-navy">!</div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-navy">Incoming ticket transfer</p>
                    <p class="text-sm text-muted">{{ $pendingIncomingTransfersCount }} {{ \Illuminate\Support\Str::plural('transfer', $pendingIncomingTransfersCount) }} waiting for your verification.</p>
                </div>
                <a href="{{ route('holder.transfers.index') }}" class="btn btn-primary w-full sm:w-auto">Review Transfer</a>
            </div>
        @endif
        <h2 id="upcoming-heading" class="text-2xl font-bold tracking-tight sm:text-3xl">Upcoming Events</h2>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <x-published-event-card :event="$event" :href="$eventLink($event)" />
            @empty
                <p class="card bg-cream p-6 text-muted sm:col-span-2 lg:col-span-3">No events are available right now.</p>
            @endforelse
        </div>
    </section>
@endsection

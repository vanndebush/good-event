@extends('layouts.app')

@section('title', 'Explore Events — GoodEvent')

@section('content')
    <section class="bg-cream py-10 sm:py-14">
        <div class="site-container">
            <h1 class="page-title">Explore Events</h1>
        </div>
    </section>

    <section class="site-container py-10" aria-label="Published events">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <x-published-event-card :event="$event" :href="route('holder.events.show', $event)"
                    :available-count="$event->available_tickets" />
            @empty
                <div class="card flex min-h-64 flex-col items-center justify-center bg-cream px-6 py-12 text-center sm:col-span-2 lg:col-span-3">
                    <h2 class="text-2xl font-extrabold tracking-tight text-navy sm:text-3xl">No events are available right now.</h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-muted sm:text-base">Check back soon for new events.</p>
                </div>
            @endforelse
        </div>
    </section>
@endsection

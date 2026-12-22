@extends('layouts.app')

@section('title', 'Explore Events — GoodEvent')

@section('content')
    <section class="bg-cream py-10 sm:py-14">
        <div class="site-container">
            <h1 class="text-3xl font-extrabold tracking-tight sm:text-5xl">Explore Events</h1>
        </div>
    </section>

    <section class="site-container py-10" aria-label="Published events">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <x-published-event-card :event="$event" :href="route('holder.events.show', $event)"
                    :available-count="$event->available_tickets" />
            @empty
                <p class="card bg-cream p-6 text-muted sm:col-span-2 lg:col-span-3">No events are available right now.</p>
            @endforelse
        </div>
    </section>
@endsection

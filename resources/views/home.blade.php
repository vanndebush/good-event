@extends('layouts.app')

@section('content')
    <section class="bg-cream py-16 text-center sm:py-24">
        <div class="site-container">
            <h1 class="mx-auto max-w-3xl text-4xl font-extrabold tracking-tight text-balance sm:text-6xl">Find events worth showing up for.</h1>
            <p class="mx-auto mt-4 max-w-xl text-lg text-muted">Find upcoming events and explore their dates and venues.</p>
            <a href="#upcoming-events" class="btn btn-primary mt-6">Explore Events</a>
        </div>
    </section>

    <section id="upcoming-events" class="site-container scroll-mt-4 py-12" aria-labelledby="upcoming-heading">
        <h2 id="upcoming-heading" class="text-2xl font-bold tracking-tight sm:text-3xl">Upcoming Events</h2>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <x-published-event-card :event="$event" />
            @empty
                <p class="card bg-cream p-6 text-muted sm:col-span-2 lg:col-span-3">No events are available right now.</p>
            @endforelse
        </div>
    </section>
@endsection

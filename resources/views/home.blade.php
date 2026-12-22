@extends('layouts.app')

@section('content')
    @php
        $featured = $events->first(fn ($event) => filled($event->banner_path));
    @endphp
    <section class="border-b border-line bg-cream py-12 sm:py-20">
        <div class="site-container grid items-center gap-10 {{ $featured ? 'lg:grid-cols-2' : '' }}">
            <div class="max-w-2xl">
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-balance sm:text-6xl">Find events worth showing up for<span class="text-coral">.</span></h1>
                <p class="mt-5 max-w-lg text-lg leading-relaxed text-muted">Find upcoming events and explore their dates and venues.</p>
                <a href="#upcoming-events" class="btn btn-primary mt-7">Explore Events <span aria-hidden="true">&rarr;</span></a>
            </div>
            @if ($featured)
                <figure class="card">
                    <img src="{{ asset('storage/'.$featured->banner_path) }}" alt="" class="aspect-[4/3] w-full object-cover" fetchpriority="high">
                    <figcaption class="flex flex-wrap items-center justify-between gap-3 bg-white p-5">
                        <span class="font-bold">{{ $featured->title }}</span>
                        <span class="text-sm text-muted">{{ $featured->venue }}</span>
                    </figcaption>
                </figure>
            @endif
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

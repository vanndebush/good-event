@extends('layouts.app')

@section('title', 'My Events — GoodEvent')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="events-heading">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 id="events-heading" class="text-3xl font-extrabold tracking-tight sm:text-5xl">My Events</h1>
            <a href="{{ route('organizer.events.create') }}" class="btn btn-primary">Create Event</a>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <article class="card flex flex-col">
                    @if ($event->banner_path)
                        <img src="{{ asset('storage/'.$event->banner_path) }}" alt="" loading="lazy" class="aspect-video w-full object-cover">
                    @endif
                    <div class="flex flex-1 flex-col items-start gap-3 p-5">
                        <h2 class="text-xl font-bold">{{ $event->title }}</h2>
                        <p class="text-sm text-muted">{{ $event->venue }}</p>
                        <p class="text-sm text-muted">{{ $event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB</p>
                        <p class="badge">{{ $event->tickets_count }} tickets issued</p>
                        <a href="{{ route('organizer.events.show', $event) }}" class="btn btn-secondary mt-auto">View Event</a>
                    </div>
                </article>
            @empty
                <p class="card bg-cream p-6 text-muted sm:col-span-2 lg:col-span-3">You have not created any events yet.</p>
            @endforelse
        </div>
    </section>
@endsection

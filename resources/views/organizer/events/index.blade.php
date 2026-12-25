@extends('layouts.app')

@section('title', 'My Events — GoodEvent')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="events-heading">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 id="events-heading" class="page-title">My Events</h1>
            <a href="{{ route('organizer.events.create') }}" class="btn btn-primary">Create Event</a>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($events as $event)
                <article class="card interactive-card flex flex-col">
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
                <div class="card flex min-h-64 flex-col items-center justify-center bg-cream px-6 py-12 text-center sm:col-span-2 lg:col-span-3">
                    <h2 class="text-2xl font-extrabold tracking-tight text-navy sm:text-3xl">You have not created any events yet.</h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-muted sm:text-base">Create your first event to start issuing tickets.</p>
                    <a href="{{ route('organizer.events.create') }}" class="btn btn-primary mt-6">Create Event</a>
                </div>
            @endforelse
        </div>
    </section>
@endsection

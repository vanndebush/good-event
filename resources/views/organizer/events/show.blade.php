@extends('layouts.app')

@section('title', $event->title.' — My Events')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <a href="{{ route('organizer.events.index') }}" class="text-sm font-semibold hover:underline">&larr; Back to My Events</a>
        @if (session('success'))
            <p role="status" class="mt-5 rounded-lg bg-cream p-3 text-sm">{{ session('success') }}</p>
        @endif
        <article class="mt-6 grid items-start gap-6 {{ $event->banner_path ? 'lg:grid-cols-2' : '' }}">
            @if ($event->banner_path)
                <img src="{{ asset('storage/'.$event->banner_path) }}" alt="" class="card aspect-video w-full object-cover">
            @endif
            <div class="space-y-5">
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $event->title }}</h1>
                <p class="whitespace-pre-line text-muted">{{ $event->description }}</p>
                <dl class="grid gap-4 rounded-xl bg-cream p-5 sm:grid-cols-2">
                    <div><dt class="text-sm font-bold">Venue</dt><dd>{{ $event->venue }}</dd></div>
                    <div>
                        <dt class="text-sm font-bold">Date and time</dt>
                        <dd>{{ $event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB</dd>
                    </div>
                    <div><dt class="text-sm font-bold">Capacity</dt><dd>{{ $event->capacity }}</dd></div>
                </dl>
            </div>
        </article>
        <section class="mt-10" aria-labelledby="inventory-heading">
            <h2 id="inventory-heading" class="text-2xl font-bold">Ticket inventory</h2>
            <dl class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach (['issued' => 'Issued', 'available' => 'Available', 'claimed' => 'Claimed', 'used' => 'Used'] as $key => $label)
                    <div class="card space-y-2 p-5">
                        <dt class="text-sm font-semibold text-muted">{{ $label }}</dt>
                        <dd class="text-3xl font-extrabold tabular-nums">{{ $ticketCounts[$key] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>
@endsection

@extends('layouts.app')

@section('title', $event['title'].' — GoodEvent')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <nav class="mb-6" aria-label="Breadcrumb">
                <a class="text-sm font-semibold hover:underline" href="{{ route('events.index') }}">&larr; Back to Explore Events</a>
        </nav>

        <article class="grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
                @if ($event['image'])
                    <div class="card bg-blush">
                        <img class="aspect-video w-full object-cover" src="{{ asset('goodevent/images/'.$event['image']) }}" alt="">
                    </div>
                @endif
                <div>
                    <header class="space-y-3">
                        <p class="badge">{{ $event['category'] }}</p>
                        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $event['title'] }}</h1>
                    </header>
                    <dl class="mt-6 grid gap-4 rounded-xl bg-cream p-5">
                        <div class="space-y-1">
                            <dt class="text-sm font-bold">Date and time</dt>
                            <dd class="text-muted">
                                <time datetime="{{ $event['date'] }}">{{ $event['dateDisplay'] }}</time>
                            </dd>
                        </div>
                        <div class="space-y-1">
                            <dt class="text-sm font-bold">Location</dt>
                            <dd class="text-muted">{{ $event['location'] }}</dd>
                        </div>
                    </dl>
                    @guest
                        <div class="mt-6 rounded-xl border border-line bg-cream p-5">
                            <p class="text-sm font-semibold text-navy">Log in to claim tickets.</p>
                            <p class="mt-2 text-sm text-muted">You can explore events without an account. Claiming a ticket requires a holder account.</p>
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}" class="btn btn-primary mt-4">Log in to continue</a>
                            @endif
                        </div>
                    @endguest
                </div>
        </article>
    </div>
@endsection

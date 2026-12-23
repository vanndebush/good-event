@extends('layouts.app')

@section('content')
    <section class="bg-cream py-14 sm:py-20" aria-labelledby="hero-heading">
        <div class="site-container text-center">
                <h1 id="hero-heading" class="mx-auto max-w-3xl text-4xl font-extrabold tracking-tight text-balance sm:text-6xl">Find events worth showing up for.</h1>
                <p class="mx-auto mt-4 max-w-xl text-lg text-muted">Find upcoming events and explore their dates and venues.</p>

                <form class="mx-auto mt-8 flex max-w-2xl flex-col gap-3 sm:flex-row" action="{{ route('events.index') }}" method="GET" role="search">
                    <label for="hero-search-input" class="sr-only">Search events</label>
                    <input
                        type="search"
                        class="field min-w-0"
                        id="hero-search-input"
                        name="q"
                        placeholder="Search events by name, category, or location..."
                    >
                    <button type="submit" class="btn btn-primary">Search Events</button>
                </form>
        </div>
    </section>

    <section id="categories" class="scroll-mt-4 py-12" aria-labelledby="categories-heading">
        <div class="site-container">
                <h2 id="categories-heading" class="text-2xl font-bold tracking-tight sm:text-3xl">Browse by Category</h2>
                <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <li><a href="{{ route('events.index', ['category' => 'music']) }}" class="card flex h-full min-h-14 items-center justify-center px-3 py-3 text-center text-sm font-semibold hover:border-coral hover:bg-cream">Music</a></li>
                    <li><a href="{{ route('events.index', ['category' => 'arts-and-culture']) }}" class="card flex h-full min-h-14 items-center justify-center px-3 py-3 text-center text-sm font-semibold hover:border-coral hover:bg-cream">Arts and Culture</a></li>
                    <li><a href="{{ route('events.index', ['category' => 'business']) }}" class="card flex h-full min-h-14 items-center justify-center px-3 py-3 text-center text-sm font-semibold hover:border-coral hover:bg-cream">Business</a></li>
                    <li><a href="{{ route('events.index', ['category' => 'food-and-drink']) }}" class="card flex h-full min-h-14 items-center justify-center px-3 py-3 text-center text-sm font-semibold hover:border-coral hover:bg-cream">Food and Drink</a></li>
                    <li><a href="{{ route('events.index', ['category' => 'sports']) }}" class="card flex h-full min-h-14 items-center justify-center px-3 py-3 text-center text-sm font-semibold hover:border-coral hover:bg-cream">Sports</a></li>
                    <li><a href="{{ route('events.index', ['category' => 'community']) }}" class="card flex h-full min-h-14 items-center justify-center px-3 py-3 text-center text-sm font-semibold hover:border-coral hover:bg-cream">Community</a></li>
                </ul>
        </div>
    </section>

    <section id="upcoming-events" class="bg-cream py-12" aria-labelledby="upcoming-events-heading">
        <div class="site-container">
                <h2 id="upcoming-events-heading" class="text-2xl font-bold tracking-tight sm:text-3xl">Upcoming Events</h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @include('events.cards', ['events' => $events])
                </div>
                <div class="mt-8 text-center">
                    <a href="{{ route('events.index') }}" class="btn btn-secondary">View All Events</a>
                </div>
        </div>
    </section>
@endsection

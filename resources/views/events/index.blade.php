@extends('layouts.app')

@section('title', 'Explore Events — GoodEvent')

@section('content')
    <section class="bg-cream py-10 sm:py-14" aria-labelledby="events-heading">
        <div class="site-container">
                <h1 id="events-heading" class="text-3xl font-extrabold tracking-tight sm:text-5xl">Explore Events</h1>
                <p class="mt-3 text-muted">Browse demo events by name, category, or location.</p>

                <form class="mt-6 max-w-2xl" action="{{ route('events.index') }}" method="get" role="search">
                    <label for="events-search-input" class="mb-2 block text-sm font-bold">Search events</label>
                    @if ($category !== '')
                        <input type="hidden" name="category" value="{{ $category }}">
                    @endif
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <input type="search" id="events-search-input" name="q" class="field min-w-0"
                            value="{{ $search }}" placeholder="Search by name, category, or location…">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>

                <nav class="mt-6" aria-label="Filter by category">
                    <ul class="flex flex-wrap gap-2">
                        @foreach (['' => 'All Events'] + $categories->all() as $slug => $label)
                            <li>
                                <a @class(['btn rounded-full', 'btn-primary' => $category === $slug, 'btn-secondary' => $category !== $slug])
                                    @if ($category === $slug) aria-current="true" @endif
                                    href="{{ route('events.index', array_filter(['q' => $search, 'category' => $slug], fn ($value) => $value !== '')) }}">
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
        </div>
    </section>

    <section class="py-10 sm:py-14" aria-labelledby="events-results-heading">
        <div class="site-container">
                <div class="mb-6 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="events-results-heading" class="text-2xl font-bold tracking-tight">Available Events</h2>
                    <p class="text-sm text-muted">{{ $events->count() }} {{ Str::plural('event', $events->count()) }}</p>
                </div>
                @if ($events->isEmpty())
                    <div class="card space-y-4 bg-cream p-6">
                        <h3 class="text-xl font-bold">No matching events found</h3>
                        <a class="btn btn-secondary" href="{{ route('events.index') }}">Show All Events</a>
                    </div>
                @else
                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @include('events.cards', ['events' => $events])
                    </div>
                @endif
        </div>
    </section>
@endsection

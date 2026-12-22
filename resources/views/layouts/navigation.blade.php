@php
    $role = auth()->user()?->role;
    $role = $role instanceof \BackedEnum ? $role->value : $role;

    $links = match ($role) {
        'organizer' => ['organizer.events.index' => 'My Events'],
        'holder' => [
            'holder.events.index' => 'Explore Events',
            'holder.tickets.index' => 'My Tickets',
            'holder.transfers.index' => 'Transfers',
        ],
        'staff' => ['staff.scanner' => 'Scanner'],
        default => ['events.index' => 'Explore Events'],
    };
@endphp

<header class="sticky top-0 z-20 border-b border-line bg-white">
    <div class="site-container flex min-h-17 items-center justify-between gap-4 lg:min-h-19">
        @include('layouts.brand')

        <button type="button" class="btn btn-secondary lg:hidden" aria-expanded="false"
            aria-controls="primary-navigation" data-menu-toggle>
            Menu
        </button>

        <nav id="primary-navigation" aria-label="Primary"
            class="menu-panel absolute inset-x-0 top-full hidden flex-col gap-1 border-b border-line bg-white p-4 shadow-card lg:static lg:flex lg:flex-row lg:items-center lg:border-0 lg:p-0 lg:shadow-none">
            @foreach ($links as $route => $label)
                @if (Route::has($route))
                    <a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs(str_replace('.index', '.*', $route))) aria-current="page" @endif>
                        {{ $label }}
                        @if ($route === 'holder.transfers.index' && isset($transfers))
                            @php
                                $incomingCount = $transfers->filter(function ($transfer) {
                                    $status = $transfer->status instanceof \BackedEnum ? $transfer->status->value : $transfer->status;
                                    return $transfer->recipient_id === auth()->id() && $status === 'pending' && $transfer->expires_at->isFuture();
                                })->count();
                            @endphp
                            <span class="badge" aria-label="{{ $incomingCount }} incoming pending transfers">{{ $incomingCount }}</span>
                        @endif
                    </a>
                @endif
            @endforeach

            @guest
                @if (Route::has('events.index'))
                    <a href="{{ route('home') }}#categories" class="nav-link">Categories</a>
                @else
                    <a href="{{ route('home') }}#upcoming-events" class="nav-link">Explore Events</a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="nav-link">Sign up</a>
                @endif
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="btn btn-primary">Log in</a>
                @endif
            @else
                <span class="max-w-44 truncate px-3 py-2 text-sm font-semibold" title="{{ auth()->user()->name }}">
                    {{ auth()->user()->name }}
                </span>
                @if (Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary w-full">Log out</button>
                    </form>
                @endif
            @endguest
        </nav>
    </div>
</header>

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

<header class="relative z-10 border-b border-line bg-white">
    <div class="site-container flex min-h-17 items-center justify-between gap-4 md:min-h-19">
        @include('layouts.brand')

        <button type="button" class="btn btn-secondary md:hidden" aria-expanded="false"
            aria-controls="primary-navigation" data-menu-toggle>
            Menu
        </button>

        <nav id="primary-navigation" aria-label="Primary"
            class="absolute inset-x-0 top-full hidden flex-col gap-1 border-b border-line bg-white p-4 shadow-card md:static md:flex md:flex-row md:items-center md:border-0 md:p-0 md:shadow-none">
            @foreach ($links as $route => $label)
                @if (Route::has($route))
                    <a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs($route)) aria-current="page" @endif>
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
                <a href="#contact" class="nav-link">Contact Us</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="nav-link">Sign up</a>
                @endif
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="btn btn-primary">Log in</a>
                @endif
            @else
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

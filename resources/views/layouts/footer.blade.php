<footer class="bg-navy text-white">
    <div class="site-container flex flex-wrap items-center justify-between gap-6 py-8">
        <a href="{{ route('home') }}" class="w-fit self-start text-2xl font-extrabold tracking-tight focus-visible:outline-white">
            GoodEvent<span class="text-coral">.</span>
        </a>

        @if (Route::has('events.index'))
            <nav aria-label="Explore">
                <ul class="flex flex-wrap gap-5 text-sm text-white/80">
                    <li><a href="{{ route('events.index') }}" class="hover:underline focus-visible:outline-white">Explore Events</a></li>
                    <li><a href="{{ route('events.index') }}#events-search-input" class="hover:underline focus-visible:outline-white">Search</a></li>
                </ul>
            </nav>
        @endif
        @if (Route::has('login') && auth()->guest())
            <nav aria-label="Account" class="flex gap-5 text-sm text-white/80">
                <a href="{{ route('login') }}" class="hover:underline focus-visible:outline-white">Log in</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="hover:underline focus-visible:outline-white">Create an account</a>
                @endif
            </nav>
        @endif
    </div>

    <div class="border-t border-white/15">
        <p class="site-container py-4 text-sm text-white/80">&copy; {{ now()->year }} GoodEvent. All rights reserved.</p>
    </div>
</footer>

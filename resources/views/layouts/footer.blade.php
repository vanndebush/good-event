<footer class="bg-navy text-white">
    <div class="site-container grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
        <a href="{{ route('home') }}" class="w-fit self-start text-2xl font-extrabold tracking-tight focus-visible:outline-white">
            GoodEvent<span class="text-coral">.</span>
        </a>

        @if (Route::has('events.index'))
            <nav aria-label="Explore" class="space-y-2">
                <h2 class="font-bold">Explore</h2>
                <ul class="space-y-2 text-sm text-white/80">
                    <li><a href="{{ route('events.index') }}" class="hover:underline focus-visible:outline-white">Explore Events</a></li>
                    <li><a href="{{ route('events.index') }}#events-search-input" class="hover:underline focus-visible:outline-white">Search</a></li>
                </ul>
            </nav>
        @endif

        <section id="contact" class="space-y-2">
            <h2 class="font-bold">Contact Us</h2>
            <p class="text-sm text-white/80">Contact information coming soon.</p>
        </section>
    </div>

    <div class="border-t border-white/15">
        <p class="site-container py-4 text-sm text-white/80">&copy; {{ now()->year }} GoodEvent. All rights reserved.</p>
    </div>
</footer>

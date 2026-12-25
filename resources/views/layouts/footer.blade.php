<footer class="bg-navy text-white">
    <div class="site-container flex flex-wrap items-center justify-between gap-4 py-5">
        <a href="{{ route('home') }}" class="w-fit self-start text-2xl font-extrabold tracking-tight focus-visible:outline-white">
            GoodEvent<span class="text-coral">.</span>
        </a>

        <p class="max-w-xs text-sm leading-relaxed text-white/80">Discover events, keep your tickets together, and enjoy a smoother entry.</p>

    </div>

    <div class="border-t border-white/15">
        <p class="site-container py-3 text-sm text-white/80">&copy; {{ now()->year }} GoodEvent. All rights reserved.</p>
    </div>
</footer>

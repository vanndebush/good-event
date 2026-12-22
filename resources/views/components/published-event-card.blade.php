@props(['event', 'href' => null, 'availableCount' => null])

<article class="card interactive-card flex h-full flex-col">
    @if ($event->banner_path)
        <img src="{{ asset('storage/'.$event->banner_path) }}" alt="" loading="lazy" class="aspect-video w-full object-cover">
    @endif
    <div class="flex flex-1 flex-col gap-3 p-5 sm:p-6">
        <h3 class="text-xl font-bold tracking-tight">{{ $event->title }}</h3>
        <p class="text-sm text-muted">{{ $event->venue }}</p>
        <time datetime="{{ $event->starts_at->toIso8601String() }}" class="text-sm text-muted">
            {{ $event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB
        </time>
        @if ($availableCount !== null)
            <p class="badge">{{ $availableCount > 0 ? $availableCount.' available' : 'No tickets remaining' }}</p>
        @endif
        @if ($href)
            <div class="mt-auto border-t border-line pt-4">
                <a href="{{ $href }}" class="btn btn-secondary w-full" aria-label="View event {{ $event->title }}">View Event <span aria-hidden="true">&rarr;</span></a>
            </div>
        @endif
    </div>
</article>

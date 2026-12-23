@foreach ($events as $event)
    <article class="card h-full transition-shadow hover:shadow-card">
        <a class="block h-full focus-visible:outline-offset-[-4px]" href="{{ route('events.show', $event['slug']) }}">
            <div class="aspect-video bg-blush">
                @if ($event['image'])
                    <img class="h-full w-full object-cover" src="{{ asset('goodevent/images/'.$event['image']) }}" alt="" loading="lazy">
                @endif
            </div>
            <div class="space-y-2 p-4 sm:p-5">
                <span class="badge">{{ $event['category'] }}</span>
                <h3 class="text-xl font-bold tracking-tight">{{ $event['title'] }}</h3>
                <div class="flex flex-col gap-1 text-sm text-muted">
                    <time datetime="{{ $event['date'] }}">{{ $event['dateDisplay'] }}</time>
                    <span>{{ $event['location'] }}</span>
                </div>
            </div>
        </a>
    </article>
@endforeach

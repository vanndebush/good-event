@extends('layouts.app')

@section('title', 'Transfers — GoodEvent')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="transfers-heading">
        <h1 id="transfers-heading" class="text-3xl font-extrabold tracking-tight sm:text-5xl">Transfers</h1>
        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($transfers as $transfer)
                @php
                    $incoming = $transfer->recipient_id === auth()->id();
                    $state = $transfer->status instanceof \BackedEnum ? $transfer->status->value : $transfer->status;
                @endphp
                <article class="card flex flex-col items-start gap-3 p-5">
                    <span class="badge">{{ str($state)->title() }}</span>
                    <h2 class="text-xl font-bold">{{ $transfer->ticket->event->title }}</h2>
                    <p class="text-sm text-muted">
                        {{ $incoming ? 'From' : 'To' }}
                        {{ $incoming ? $transfer->sender->name : $transfer->recipient->name }}
                    </p>
                    <p class="text-sm text-muted">
                        Expires {{ $transfer->expires_at->setTimezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB
                    </p>
                    <a href="{{ route('holder.transfers.show', $transfer) }}" class="btn btn-secondary mt-auto">
                        {{ $incoming && $state === 'pending' ? 'Verify Transfer' : 'View Transfer' }}
                    </a>
                </article>
            @empty
                <div class="card space-y-4 bg-cream p-6 sm:col-span-2 lg:col-span-3">
                    <p>You do not have any transfers yet.</p>
                    <a href="{{ route('holder.tickets.index') }}" class="btn btn-secondary">My Tickets</a>
                </div>
            @endforelse
        </div>
    </section>
@endsection

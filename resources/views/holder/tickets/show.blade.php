@extends('layouts.app')

@section('title', $ticket->event->title.' — My Tickets')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="mx-auto flex max-w-xl items-center gap-2 text-sm text-muted">
            <a href="{{ route('holder.tickets.index') }}" class="font-semibold hover:text-navy hover:underline">My Tickets</a>
            <span aria-hidden="true">/</span>
            <span class="truncate text-navy" aria-current="page">{{ $ticket->event->title }}</span>
        </nav>

        @php
            $ticketStatus = $ticket->status instanceof \BackedEnum ? $ticket->status->value : $ticket->status;
        @endphp

        @if ($ticketStatus === 'used')
            <section role="status" class="card mx-auto mt-5 flex max-w-xl items-center gap-4 border-success/20 bg-success-surface p-4 sm:p-5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-success text-white sm:h-14 sm:w-14">
                    <svg aria-hidden="true" class="h-7 w-7 sm:h-8 sm:w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m5 12 4 4L19 6" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h2 class="text-lg font-extrabold text-success sm:text-xl">You're checked in!</h2>
                    <p class="mt-1 text-sm leading-snug text-muted">Your entry is recorded. Enjoy the event!</p>
                </div>
            </section>
        @endif

        <article class="card mx-auto mt-5 max-w-xl space-y-5 p-4 sm:p-7">
            @if ($ticket->event->banner_path)
                <img src="{{ asset('storage/'.$ticket->event->banner_path) }}" alt="" class="aspect-video w-full rounded-xl object-cover">
            @endif
            <x-ticket-status :status="$ticket->status" />
            <h1 class="page-title">{{ $ticket->event->title }}</h1>

            <dl class="grid gap-4 rounded-xl bg-cream p-5 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-bold">Ticket reference</dt>
                    <dd class="break-all text-muted">{{ $ticket->id }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-bold">Venue</dt>
                    <dd class="text-muted">{{ $ticket->event->venue }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-bold">Date and time</dt>
                    <dd class="text-muted">{{ $ticket->event->starts_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB</dd>
                </div>
                @if ($ticket->used_at)
                    <div>
                        <dt class="text-sm font-bold">Used at</dt>
                        <dd class="text-muted">{{ $ticket->used_at->setTimezone('Asia/Jakarta')->format('D, d M Y · H:i') }} WIB</dd>
                    </div>
                @endif
            </dl>

            @if (session('success'))
                <p role="status" class="rounded-lg bg-cream p-3 text-sm">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="rounded-lg bg-danger-surface p-3 text-sm text-danger">{{ session('error') }}</p>
            @endif

            @if ($ticketStatus === 'active' && ! $pendingTransfer)
                <div class="grid gap-3 sm:grid-cols-2">
                    <a href="{{ route('holder.tickets.qr', $ticket) }}" class="btn btn-primary w-full">Show Entry QR</a>
                    <a href="{{ route('holder.transfers.create', $ticket) }}" class="btn btn-secondary w-full">Transfer Ticket</a>
                </div>
            @elseif ($pendingTransfer || $ticketStatus === 'transfer_pending')
                <p class="text-sm font-semibold text-muted">The entry QR is unavailable while this transfer is pending.</p>
                @if ($pendingTransfer)
                    <p class="text-sm text-muted">If you have lost the code, cancel this transfer and start again.</p>
                    <form method="POST" action="{{ route('holder.transfers.cancel', $pendingTransfer) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Cancel Transfer</button>
                    </form>
                @endif
            @endif
        </article>
    </div>
@endsection

@extends('layouts.app')

@section('title', $ticket->event->title.' — My Tickets')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <a href="{{ route('holder.tickets.index') }}" class="text-sm font-semibold hover:underline">&larr; Back to My Tickets</a>

        <article class="card mt-6 max-w-2xl space-y-5 p-5 sm:p-8">
            <x-ticket-status :status="$ticket->status" />
            <h1 class="text-3xl font-extrabold tracking-tight">{{ $ticket->event->title }}</h1>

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

            @php
                $ticketStatus = $ticket->status instanceof \BackedEnum ? $ticket->status->value : $ticket->status;
            @endphp

            @if ($ticketStatus === 'active' && ! $pendingTransfer)
                <a href="{{ route('holder.tickets.qr', $ticket) }}" class="btn btn-primary">Show Entry QR</a>
            @elseif ($pendingTransfer || $ticketStatus === 'transfer_pending')
                <p class="text-sm font-semibold text-muted">The entry QR is unavailable while this transfer is pending.</p>
            @elseif ($ticketStatus === 'used')
                <p class="text-sm text-muted">This ticket has already been used.</p>
            @endif
        </article>
    </div>
@endsection

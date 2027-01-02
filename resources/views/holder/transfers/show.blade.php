@extends('layouts.app')

@section('title', 'Transfer Details — GoodEvent')

@section('content')
    @php
        $incoming = $transfer->recipient_id === auth()->id();
        $state = $transfer->status instanceof \BackedEnum ? $transfer->status->value : $transfer->status;
    @endphp

    <div class="site-container py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="mx-auto flex max-w-xl items-center gap-2 text-sm text-muted">
            <a href="{{ route('holder.transfers.index') }}" class="font-semibold hover:text-navy hover:underline">Transfers</a>
            <span aria-hidden="true">/</span>
            <span class="text-navy" aria-current="page">Transfer details</span>
        </nav>
        <article class="card mx-auto mt-6 max-w-xl space-y-5 p-5 sm:p-8"
            @if ($state === 'pending') data-transfer-watch="{{ route('holder.transfers.status', $transfer) }}" @endif>
            <span class="badge">{{ str($state)->title() }}</span>
            <h1 class="page-title">{{ $transfer->ticket->event->title }}</h1>
            <dl class="grid gap-4 rounded-xl bg-cream p-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="font-bold">Sender</dt>
                    <dd>{{ $transfer->sender->name }}</dd>
                </div>
                <div>
                    <dt class="font-bold">Recipient</dt>
                    <dd>{{ $transfer->recipient->name }}</dd>
                </div>
                <div>
                    <dt class="font-bold">Ticket reference</dt>
                    <dd class="break-all">{{ $transfer->ticket_id }}</dd>
                </div>
                <div>
                    <dt class="font-bold">Expires</dt>
                    <dd>{{ $transfer->expires_at->setTimezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB</dd>
                </div>
            </dl>

            @if (session('success'))
                <p role="status" class="rounded-lg bg-cream p-3 text-sm">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="rounded-lg bg-danger-surface p-3 text-sm text-danger">{{ session('error') }}</p>
            @endif

            @if ($state === 'pending' && $incoming)
                <p class="text-sm text-muted">Ask the sender for the six-digit code. {{ $remainingAttempts }} attempts remaining.</p>
                <form method="POST" action="{{ route('holder.transfers.accept', $transfer) }}" class="space-y-4">
                    @csrf
                    <x-form-field name="transfer_code" label="Transfer code" type="text" inputmode="numeric"
                        pattern="[0-9]{6}" minlength="6" maxlength="6" required autocomplete="off"
                        hint="Enter all six digits, including any leading zero." />
                    <button type="submit" class="btn btn-primary">Accept Transfer</button>
                </form>
            @elseif ($state === 'pending')
                <p class="text-sm text-muted">Waiting for the recipient to accept. If you lost the code, cancel and start again.</p>
                <form method="POST" action="{{ route('holder.transfers.cancel', $transfer) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Cancel Transfer</button>
                </form>
            @elseif ($state === 'accepted')
                <p class="text-sm text-muted">The ticket was transferred to the recipient.</p>
                @if ($incoming)
                    <a href="{{ route('holder.tickets.show', $transfer->ticket) }}" class="btn btn-primary">View Ticket</a>
                @endif
            @elseif ($state === 'expired')
                <p class="text-sm text-muted">This transfer expired. The ticket remained with the sender.</p>
            @elseif ($state === 'cancelled')
                <p class="text-sm text-muted">This transfer was cancelled. The ticket remained with the sender.</p>
            @endif
        </article>
    </div>
@endsection

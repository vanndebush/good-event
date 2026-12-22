@extends('layouts.app')

@section('title', 'Entry QR — GoodEvent')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <a href="{{ route('holder.tickets.show', $ticket) }}" class="text-sm font-semibold hover:underline">&larr; Back to Ticket</a>

        <section class="card mx-auto mt-6 max-w-lg space-y-5 p-5 sm:p-8"
            data-ticket-qr data-token-url="{{ route('holder.tickets.qr-token', $ticket) }}" aria-labelledby="qr-heading">
            <h1 id="qr-heading" class="page-title">Entry QR</h1>
            <p class="break-all text-sm text-muted">Ticket {{ $ticket->id }}</p>
            <img data-qr-image hidden alt="Your ticket entry QR" width="320" height="320" class="mx-auto h-auto max-w-full rounded-xl border border-line bg-white">
            <p data-qr-countdown class="text-center text-sm font-semibold tabular-nums"></p>
            <p data-qr-status role="status" class="text-sm text-muted">Loading your QR…</p>
            <button data-qr-retry type="button" hidden class="btn btn-secondary">Try again</button>
            <noscript><p class="text-sm text-danger">Enable JavaScript to display your entry QR.</p></noscript>
        </section>
    </div>
@endsection

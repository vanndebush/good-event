@extends('layouts.app')

@section('title', 'Entry QR — GoodEvent')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="mx-auto flex max-w-lg items-center gap-2 text-sm text-muted">
            <a href="{{ route('holder.tickets.show', $ticket) }}" class="font-semibold hover:text-navy hover:underline">Ticket details</a>
            <span aria-hidden="true">/</span>
            <span class="text-navy" aria-current="page">Entry QR</span>
        </nav>

        <section class="card mx-auto mt-6 max-w-lg space-y-5 p-5 sm:p-8"
            data-ticket-qr data-token-url="{{ route('holder.tickets.qr-token', $ticket) }}"
            data-ticket-url="{{ route('holder.tickets.show', $ticket) }}" aria-labelledby="qr-heading">
            <h1 id="qr-heading" class="page-title">Entry QR</h1>
            <p class="break-all text-sm text-muted">Ticket {{ $ticket->id }}</p>
            <img data-qr-image hidden alt="Your ticket entry QR" width="320" height="320" class="mx-auto h-auto max-w-full rounded-xl border border-line bg-white">
            <div data-qr-token-panel hidden>
                <label for="entry-qr-token" class="block text-sm font-semibold">QR token for manual entry</label>
                <textarea id="entry-qr-token" data-qr-token readonly rows="2" class="field mt-2 w-full break-all font-mono text-xs"></textarea>
                <button data-qr-copy type="button" class="btn btn-secondary mt-2">Copy QR Token</button>
            </div>
            <p data-qr-countdown class="text-center text-sm font-semibold tabular-nums"></p>
            <div data-qr-rejected hidden class="flex items-center gap-4 rounded-xl border border-danger/20 bg-danger-surface p-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-danger text-white sm:h-14 sm:w-14">
                    <svg aria-hidden="true" class="h-7 w-7 sm:h-8 sm:w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h2 class="text-lg font-extrabold text-danger sm:text-xl">Entry QR unavailable</h2>
                    <p class="mt-1 text-sm leading-snug text-muted">Check the message below for details.</p>
                </div>
            </div>
            <p data-qr-status role="status" class="text-sm text-muted">Loading your QR…</p>
            <button data-qr-retry type="button" hidden class="btn btn-secondary">Try again</button>
            <noscript><p class="text-sm text-danger">Enable JavaScript to display your entry QR.</p></noscript>
        </section>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Transfer Ticket — GoodEvent')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="mx-auto flex max-w-lg items-center gap-2 text-sm text-muted">
            <a href="{{ route('holder.tickets.show', $ticket) }}" class="font-semibold hover:text-navy hover:underline">Ticket details</a>
            <span aria-hidden="true">/</span>
            <span class="text-navy" aria-current="page">Transfer Ticket</span>
        </nav>

        <section class="card mx-auto mt-6 max-w-lg space-y-5 p-5 sm:p-8" aria-labelledby="transfer-heading" data-transfer>
            <h1 id="transfer-heading" class="page-title">Transfer Ticket</h1>
            <p class="break-all text-sm text-muted">Ticket {{ $ticket->id }}</p>
            <p class="text-sm text-muted">Send this ticket to another holder. Your entry QR will be unavailable while the transfer is pending.</p>

            @if (session('success'))
                <p role="status" class="rounded-lg bg-cream p-3 text-sm">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="rounded-lg bg-danger-surface p-3 text-sm text-danger">{{ session('error') }}</p>
            @endif

            <form method="POST" action="{{ route('holder.transfers.store', $ticket) }}" data-transfer-form class="space-y-4">
                @csrf
                <x-form-field name="recipient_email" label="Recipient email" type="email" required autocomplete="off"
                    aria-describedby="recipient-email-error" />
                <p data-recipient-error id="recipient-email-error" hidden class="text-sm text-danger"></p>
                <button data-start-transfer type="submit" class="btn btn-primary">Start Transfer</button>
            </form>

            <p data-transfer-message role="status" class="text-sm text-muted"></p>
            <div data-transfer-pending hidden class="space-y-4"
                data-status-template="{{ route('holder.transfers.status', '__transfer__') }}"
                data-detail-template="{{ route('holder.transfers.show', '__transfer__') }}">
                <p>Share this code with the recipient outside GoodEvent. It is shown only once.</p>
                <p data-transfer-code class="rounded-lg bg-cream p-4 text-center font-mono text-3xl font-bold tracking-widest"></p>
                <p data-transfer-countdown class="text-sm text-muted tabular-nums"></p>
                <form data-cancel-transfer method="POST"
                    data-action-template="{{ route('holder.transfers.cancel', '__transfer__') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Cancel Transfer</button>
                </form>
            </div>
            <a data-transfer-status-link href="{{ route('holder.tickets.show', $ticket) }}" class="inline-block text-sm font-bold underline underline-offset-4">Check ticket status</a>
            <noscript><p class="text-sm text-danger">Enable JavaScript to start a transfer and view its code.</p></noscript>
        </section>
    </div>
@endsection

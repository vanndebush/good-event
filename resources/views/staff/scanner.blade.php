@extends('layouts.app')

@section('title', 'Scanner — GoodEvent')

@section('content')
    <div class="site-container py-10 sm:py-14" data-scanner data-scan-url="{{ route('staff.scan') }}">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-5xl">Ticket Scanner</h1>
        <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
            <section class="card space-y-5 p-5 sm:p-8" aria-labelledby="scanner-heading">
                <h2 id="scanner-heading" class="text-xl font-bold">Scan entry QR</h2>
                <video data-camera hidden muted playsinline class="aspect-video w-full rounded-lg bg-navy object-cover"></video>
                <p data-camera-status role="status" class="text-sm text-muted">Start the camera or enter a token below.</p>
                <div class="flex flex-wrap gap-3">
                    <button data-start-camera type="button" class="btn btn-primary">Start Camera</button>
                    <button data-stop-camera type="button" hidden class="btn btn-secondary">Stop Camera</button>
                </div>
                <form data-scan-form class="space-y-3">
                    <label for="manual-token" class="block text-sm font-semibold">QR token</label>
                    <textarea id="manual-token" name="qr_token" data-token class="field min-h-28" rows="4"
                        maxlength="512" required spellcheck="false" autocomplete="off"></textarea>
                    <button data-validate type="submit" class="btn btn-secondary">Validate Ticket</button>
                </form>
            </section>

            <section class="card space-y-4 p-5 sm:p-8" aria-labelledby="result-heading">
                <h2 id="result-heading" class="text-xl font-bold">Validation Result</h2>
                <div data-result class="rounded-lg border border-line bg-cream p-4" role="status">
                    <h3 data-result-title class="text-lg font-bold">Waiting for scan</h3>
                    <p data-result-message class="mt-2 text-sm">The validation result will appear here.</p>
                </div>
                <dl data-ticket-info hidden class="grid gap-3 text-sm">
                    <div><dt class="font-bold">Event</dt><dd data-event-title></dd></div>
                    <div><dt class="font-bold">Ticket reference</dt><dd data-ticket-id class="break-all"></dd></div>
                    <div><dt class="font-bold">Holder</dt><dd data-owner-name></dd></div>
                </dl>
                <button data-scan-again type="button" hidden class="btn btn-primary">Scan Again</button>
            </section>
        </div>
    </div>
@endsection

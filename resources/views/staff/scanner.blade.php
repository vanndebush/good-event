@extends('layouts.app')

@section('title', 'Scanner — GoodEvent')

@section('content')
    <div class="site-container py-10 sm:py-14" data-scanner data-scan-url="{{ route('staff.scan') }}">
        <h1 class="page-title">Ticket Scanner</h1>
        <div data-scan-layout class="mt-6 grid items-start gap-6 lg:grid-cols-2">
            <section data-scan-input class="card space-y-5 p-5 sm:p-8" aria-labelledby="scanner-heading">
                <h2 id="scanner-heading" class="text-xl font-bold">Scan entry QR</h2>
                <video data-camera hidden muted playsinline class="aspect-video w-full rounded-lg bg-navy object-cover"></video>
                <p data-camera-status role="status" class="text-sm text-muted">Start the camera or enter a token below.</p>
                <div class="flex flex-wrap gap-3">
                    <button data-start-camera type="button" class="btn btn-primary">Start Camera</button>
                    <button data-stop-camera type="button" hidden class="btn btn-secondary">Stop Camera</button>
                </div>
                <details class="rounded-xl border border-line bg-page p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-navy">Can't use the camera? Enter QR token manually</summary>
                    <form data-scan-form class="mt-4 space-y-3">
                        <label for="manual-token" class="block text-sm font-semibold">QR token</label>
                        <textarea id="manual-token" name="qr_token" data-token class="field min-h-28" rows="4"
                            maxlength="512" required spellcheck="false" autocomplete="off"></textarea>
                        <button data-validate type="submit" class="btn btn-secondary">Validate Ticket</button>
                    </form>
                </details>
            </section>

            <section class="card space-y-4 p-5 sm:p-8 lg:sticky lg:top-25" aria-labelledby="result-heading">
                <h2 id="result-heading" class="text-xl font-bold">Validation Result</h2>
                <div data-result class="rounded-lg border border-line bg-cream p-4" role="status">
                    <div data-result-icon hidden class="mb-4 flex h-16 w-16 items-center justify-center rounded-full text-white">
                        <svg data-result-check hidden aria-hidden="true" class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6" /></svg>
                        <svg data-result-cross hidden aria-hidden="true" class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 5l14 14M19 5 5 19" /></svg>
                    </div>
                    <h3 data-result-title class="text-lg font-bold">Waiting for scan</h3>
                    <p data-result-message class="mt-2 text-sm">The validation result will appear here.</p>
                    <p data-result-help hidden class="mt-3 text-sm font-medium"></p>
                </div>
                <dl data-ticket-info hidden class="grid gap-4 rounded-xl bg-cream p-5 text-sm sm:grid-cols-2">
                    <div><dt class="font-bold text-navy">Event</dt><dd data-event-title class="mt-1 text-muted"></dd></div>
                    <div><dt class="font-bold text-navy">Holder</dt><dd data-owner-name class="mt-1 text-muted"></dd></div>
                    <div class="sm:col-span-2"><dt class="font-bold text-navy">Ticket reference</dt><dd data-ticket-id class="mt-1 break-all font-mono text-muted"></dd></div>
                </dl>
                <button data-scan-again type="button" hidden class="btn btn-primary">Scan Again</button>
            </section>
        </div>
    </div>
@endsection

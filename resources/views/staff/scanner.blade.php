@extends('layouts.app')

@section('title', 'Scanner — GoodEvent')

@section('content')
    <div class="site-container flex h-[calc(100dvh-4.25rem)] flex-col overflow-hidden py-3 lg:h-[calc(100dvh-4.75rem)]" data-scanner data-scan-url="{{ route('staff.scan') }}">
        <h1 class="shrink-0 text-center text-xl font-extrabold sm:text-2xl">Ticket Scanner</h1>

        <div data-scan-layout class="mx-auto mt-3 flex min-h-0 w-full max-w-xl flex-1 flex-col">
            <section data-scan-input class="card flex min-h-0 flex-1 flex-col" aria-label="Scan entry QR">
                <div class="relative min-h-0 flex-1 bg-navy">
                    <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-4 text-center text-white/75">
                        <svg aria-hidden="true" class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 9V5a1 1 0 0 1 1-1h4M15 4h4a1 1 0 0 1 1 1v4M20 15v4a1 1 0 0 1-1 1h-4M9 20H5a1 1 0 0 1-1-1v-4M4 12h16" />
                        </svg>
                        <p class="text-sm">Start the camera and point it at a ticket QR.</p>
                    </div>
                    <video data-camera hidden muted playsinline class="absolute inset-0 h-full w-full object-cover"></video>
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                        <div class="aspect-square h-[min(55vw,35dvh)] max-h-56 rounded-2xl border-2 border-white/80"></div>
                    </div>
                </div>

                <div class="shrink-0 space-y-3 p-4">
                    <p data-camera-status role="status" class="text-center text-sm text-muted">Ready to scan.</p>
                    <div class="flex justify-center gap-3">
                        <button data-start-camera type="button" class="btn btn-primary">Start Camera</button>
                        <button data-stop-camera type="button" hidden class="btn btn-secondary">Stop Camera</button>
                    </div>
                    <details class="rounded-lg border border-line bg-page px-3 py-2">
                        <summary class="cursor-pointer text-center text-sm font-semibold">Enter QR token manually</summary>
                        <form data-scan-form class="mt-3 max-h-[30dvh] space-y-2 overflow-y-auto">
                            <label for="manual-token" class="block text-sm font-semibold">QR token</label>
                            <textarea id="manual-token" name="qr_token" data-token class="field min-h-20" rows="2"
                                maxlength="512" required spellcheck="false" autocomplete="off"></textarea>
                            <button data-validate type="submit" class="btn btn-secondary w-full">Validate Ticket</button>
                        </form>
                    </details>
                </div>
            </section>

            <section hidden class="card flex min-h-0 flex-1 flex-col justify-center gap-3 p-4 text-center sm:p-6" aria-label="Validation result">
                <div data-result class="flex w-full flex-col items-center rounded-xl border border-line bg-cream p-4 text-center" role="status">
                    <div data-result-icon hidden class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full text-white">
                        <span data-result-check hidden><svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6" /></svg></span>
                        <span data-result-cross hidden><svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 5l14 14M19 5 5 19" /></svg></span>
                    </div>
                    <h2 data-result-title class="text-xl font-extrabold">Waiting for scan</h2>
                    <p data-result-message class="mt-1 text-sm">The validation result will appear here.</p>
                    <p data-result-help hidden class="mt-2 text-sm font-medium"></p>
                </div>
                <dl data-ticket-info hidden class="grid grid-cols-2 gap-2 rounded-xl bg-cream p-4 text-left text-sm">
                    <div><dt class="font-bold">Event</dt><dd data-event-title class="text-muted"></dd></div>
                    <div><dt class="font-bold">Holder</dt><dd data-owner-name class="text-muted"></dd></div>
                    <div class="col-span-2"><dt class="font-bold">Ticket reference</dt><dd data-ticket-id class="break-all font-mono text-xs text-muted"></dd></div>
                </dl>
                <button data-scan-again type="button" hidden class="btn btn-primary w-full">Scan Again</button>
            </section>
        </div>
    </div>
@endsection

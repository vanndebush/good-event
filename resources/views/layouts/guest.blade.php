@extends('layouts.base')

@section('body')
    <div class="grid min-h-dvh flex-1 grid-rows-[auto_1fr] lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:grid-rows-1">
        <aside class="flex flex-col bg-navy px-6 py-4 text-white sm:px-10 lg:px-14 lg:py-10">
            <a href="{{ route('home') }}" class="w-fit text-2xl font-extrabold tracking-tight focus-visible:outline-coral">GoodEvent<span class="text-coral">.</span></a>
            <div class="hidden flex-1 items-center py-12 lg:flex">
                <div class="max-w-md space-y-6">
                    <p class="text-5xl font-extrabold leading-tight tracking-tight text-balance">Your next<br>great experience<span class="text-coral">.</span></p>
                    <p class="max-w-sm text-lg leading-relaxed text-white/75">Discover events, keep your tickets together, and have your entry QR ready when you arrive.</p>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-col bg-cream">
            <main id="main-content" class="flex flex-1 items-center justify-center px-4 py-8 sm:px-8 lg:py-10">
                <div class="card w-full max-w-md p-6 sm:p-8">
                    @yield('content')
                </div>
            </main>
            <footer class="px-4 pb-6 text-center text-xs text-muted">
                &copy; {{ now()->year }} GoodEvent. All rights reserved.
            </footer>
        </div>
    </div>
@endsection

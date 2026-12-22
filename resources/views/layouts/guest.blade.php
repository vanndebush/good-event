@extends('layouts.base')

@section('body')
    <main id="main-content" class="grid flex-1 grid-rows-[auto_1fr] lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:grid-rows-1">
        <aside class="flex flex-col justify-between gap-10 bg-navy p-6 text-white sm:px-10 lg:p-14">
            <a href="{{ route('home') }}" class="w-fit text-2xl font-extrabold tracking-tight focus-visible:outline-coral">GoodEvent<span class="text-coral">.</span></a>
            <div class="hidden max-w-md space-y-6 lg:block">
                <p class="text-5xl font-extrabold leading-tight tracking-tight text-balance">Your next<br>great experience<span class="text-coral">.</span></p>
                <p class="max-w-sm text-lg leading-relaxed text-white/75">Discover events, keep your tickets together, and have your entry QR ready when you arrive.</p>
            </div>
            <a href="{{ route('home') }}" class="hidden w-fit text-sm font-semibold text-white/75 underline-offset-4 hover:text-white hover:underline focus-visible:outline-coral lg:block">&larr; Explore GoodEvent</a>
        </aside>

        <div class="flex items-center justify-center bg-cream px-4 py-10 sm:px-8 sm:py-14">
            <div class="card w-full max-w-md p-6 sm:p-9">
            @yield('content')
            </div>
        </div>
    </main>

    @include('layouts.footer')
@endsection

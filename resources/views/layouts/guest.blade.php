@extends('layouts.base')

@section('body')
    <header class="border-b border-line bg-white">
        <div class="site-container flex min-h-17 items-center">
            @include('layouts.brand')
        </div>
    </header>

    <main id="main-content" class="grid flex-1 place-items-center bg-cream px-4 py-12">
        <div class="card w-full max-w-md p-6 sm:p-8">
            @yield('content')
        </div>
    </main>

    @include('layouts.footer')
@endsection

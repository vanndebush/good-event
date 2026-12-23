@extends('layouts.base')

@section('body')
    @include('layouts.navigation')

    <main id="main-content" class="flex-1 bg-page">
        @yield('content')
    </main>

    @unless (request()->routeIs('staff.scanner'))
        @include('layouts.footer')
    @endunless
@endsection

@extends('layouts.base')

@section('body')
    @include('layouts.navigation')

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    @include('layouts.footer')
@endsection

@extends('layouts.base')

@section('title', 'Page not found — GoodEvent')

@section('body')
    <main id="main-content" class="flex flex-1 flex-col items-center justify-center gap-4 bg-page p-6 text-center">
        <p class="text-sm font-bold text-muted">404</p>
        <h1 class="page-title">Page not found</h1>
        <p class="max-w-md text-muted">This page does not exist or has been removed.</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Back to Home</a>
    </main>
@endsection

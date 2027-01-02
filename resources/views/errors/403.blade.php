@extends('layouts.base')

@section('title', 'Access denied — GoodEvent')

@section('body')
    <main id="main-content" class="flex flex-1 flex-col items-center justify-center gap-4 bg-page p-6 text-center">
        <p class="text-sm font-bold text-muted">403</p>
        <h1 class="page-title">Access denied</h1>
        <p class="max-w-md text-muted">Your account does not have access to this page.</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Back to Home</a>
    </main>
@endsection

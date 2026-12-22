@extends('layouts.guest')

@section('title', 'Log in — GoodEvent')

@section('content')
    <header class="space-y-2">
        <h1 class="text-3xl font-extrabold tracking-tight">Welcome back</h1>
        <p class="text-sm text-muted">Log in to your GoodEvent account.</p>
    </header>

    @if (session('error'))
        <p class="mt-5 rounded-lg bg-danger-surface px-3 py-2 text-sm font-medium text-danger" role="alert">
            {{ session('error') }}
        </p>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
        @csrf

        <x-form-field id="login-email" name="email" label="Email address" type="email" autocomplete="username"
            :value="old('email')" maxlength="255" required />

        <x-form-field id="login-password" name="password" label="Password" type="password"
            autocomplete="current-password" required />

        <button type="submit" class="btn btn-primary w-full">Log in</button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-muted">
            New to GoodEvent?
            <a href="{{ route('register') }}" class="font-bold text-navy underline underline-offset-4">Create an account</a>
        </p>
    @endif
@endsection

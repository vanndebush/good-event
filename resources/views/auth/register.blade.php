@extends('layouts.guest')

@section('title', 'Sign up — GoodEvent')

@section('content')
    <header class="space-y-2 text-center">
        <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Create your account</h1>
        <p class="text-sm leading-relaxed text-muted">Discover events and keep your tickets in one place.</p>
    </header>

    @if (session('error'))
        <p class="mt-5 rounded-lg bg-danger-surface px-3 py-2 text-sm font-medium text-danger" role="alert">
            {{ session('error') }}
        </p>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
        @csrf

        <x-form-field id="register-name" name="name" label="Full name" type="text" autocomplete="name"
            :value="old('name')" maxlength="100" required />

        <x-form-field id="register-email" name="email" label="Email address" type="email" autocomplete="email"
            :value="old('email')" required />

        <x-form-field id="register-password" name="password" label="Password" type="password" autocomplete="new-password"
            hint="Use at least 8 characters." minlength="8" required />

        <x-form-field id="register-password-confirmation" name="password_confirmation" label="Confirm password"
            type="password" autocomplete="new-password" minlength="8" required />

        <button type="submit" class="btn btn-primary w-full">Create account</button>
    </form>

    @if (Route::has('login'))
        <p class="mt-6 text-center text-sm text-muted">
            Already have an account?
            <a href="{{ route('login') }}" class="font-bold text-navy underline underline-offset-4">Log in</a>
        </p>
    @endif
@endsection

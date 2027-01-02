@extends('layouts.guest')

@section('title', 'Sign up — GoodEvent')

@section('content')
    <header class="space-y-2 text-center">
        <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Create your account</h1>
        <p class="text-sm leading-relaxed text-muted">Join as an event organizer or a ticket holder.</p>
    </header>

    @if (session('error'))
        <p class="mt-5 rounded-lg bg-danger-surface px-3 py-2 text-sm font-medium text-danger" role="alert">
            {{ session('error') }}
        </p>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
        @csrf

        <fieldset class="space-y-2">
            <legend class="text-sm font-semibold">Sign up as</legend>
            <div class="grid grid-cols-2 gap-3">
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line p-3 text-sm">
                    <input type="radio" name="role" value="holder" @checked(old('role', 'holder') === 'holder') required>
                    Holder
                </label>
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line p-3 text-sm">
                    <input type="radio" name="role" value="organizer" @checked(old('role') === 'organizer') required>
                    Organizer
                </label>
            </div>
            @error('role')
                <p class="text-sm text-danger">{{ $message }}</p>
            @enderror
        </fieldset>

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

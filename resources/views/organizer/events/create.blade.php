@extends('layouts.app')

@section('title', 'Create Event — GoodEvent')

@section('content')
    <div class="site-container py-8 sm:py-12">
        <nav aria-label="Breadcrumb" class="mx-auto flex max-w-2xl items-center gap-2 text-sm text-muted">
            <a href="{{ route('organizer.events.index') }}" class="font-semibold hover:text-navy hover:underline">My Events</a>
            <span aria-hidden="true">/</span>
            <span class="text-navy" aria-current="page">Create Event</span>
        </nav>
        <section class="card mx-auto mt-6 max-w-2xl space-y-6 p-5 sm:p-8" aria-labelledby="create-heading">
            <h1 id="create-heading" class="page-title">Create Event</h1>
            @if (session('error'))
                <p role="alert" class="rounded-lg bg-danger-surface p-3 text-sm text-danger">{{ session('error') }}</p>
            @endif

            <form method="POST" action="{{ route('organizer.events.store') }}" enctype="multipart/form-data"
                data-create-event class="space-y-5">
                @csrf
                <x-form-field name="title" label="Event name" type="text" :value="old('title')" maxlength="150" required />

                <div class="space-y-1.5">
                    <label for="event-description" class="block text-sm font-semibold">Description</label>
                    <textarea id="event-description" name="description" rows="5" required
                        @class(['field', 'border-danger' => $errors->has('description')])
                        @error('description') aria-invalid="true" aria-describedby="event-description-error" @enderror>{{ old('description') }}</textarea>
                    @error('description')
                        <p id="event-description-error" class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <x-form-field name="venue" label="Venue" type="text" :value="old('venue')" maxlength="150" required />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form-field name="starts_date" label="Date (WIB)" type="date" :value="old('starts_date')"
                        :min="now('Asia/Jakarta')->format('Y-m-d')" required />
                    <x-form-field name="starts_time" label="Time (WIB)" type="time" :value="old('starts_time')" required />
                </div>
                <x-form-field name="capacity" label="Ticket capacity" type="number" min="1" max="500" step="1"
                    :value="old('capacity')" hint="Enter 1–500. Creating the event issues this many tickets." required />
                <x-form-field name="banner" label="Banner (optional)" type="file" accept=".jpg,.jpeg,.png,.webp"
                    hint="JPG, PNG, or WebP, up to 2 MB. Select the file again if the form needs correcting." />

                <button type="submit" class="btn btn-primary">Create Event</button>
            </form>
        </section>
    </div>
@endsection

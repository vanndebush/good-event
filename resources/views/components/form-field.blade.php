@props(['name', 'label', 'hint' => null])

@php
    $id = $attributes->get('id', str_replace('_', '-', $name));
    $hasError = $errors->has($name);
    $descriptionIds = array_filter([$hint ? $id.'-hint' : null, $hasError ? $id.'-error' : null]);
@endphp

<div class="space-y-1.5">
    <label for="{{ $id }}" class="block text-sm font-semibold">{{ $label }}</label>
    <div class="relative">
        <input
        {{ $attributes->except('id')->class(['field', 'border-danger' => $hasError, 'pr-20' => $attributes->get('type') === 'password']) }}
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($hasError) aria-invalid="true" @endif
        @if ($descriptionIds) aria-describedby="{{ implode(' ', $descriptionIds) }}" @endif
        >
        @if ($attributes->get('type') === 'password')
            <button type="button" class="absolute inset-y-0 right-1 my-1 min-w-16 rounded-lg px-3 text-sm font-bold text-muted hover:bg-cream hover:text-navy"
                data-password-toggle="{{ $id }}" aria-controls="{{ $id }}" aria-pressed="false" aria-label="Show {{ strtolower($label) }}">Show</button>
        @endif
    </div>
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $id }}-error" class="text-sm font-medium text-danger">{{ $message }}</p>
    @enderror
</div>

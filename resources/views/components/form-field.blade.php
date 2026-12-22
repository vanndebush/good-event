@props(['name', 'label', 'hint' => null])

@php
    $id = $attributes->get('id', str_replace('_', '-', $name));
    $hasError = $errors->has($name);
    $descriptionIds = array_filter([$hint ? $id.'-hint' : null, $hasError ? $id.'-error' : null]);
@endphp

<div class="space-y-1.5">
    <label for="{{ $id }}" class="block text-sm font-semibold">{{ $label }}</label>
    <input
        {{ $attributes->except('id')->class(['field', 'border-danger' => $hasError]) }}
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($hasError) aria-invalid="true" @endif
        @if ($descriptionIds) aria-describedby="{{ implode(' ', $descriptionIds) }}" @endif
    >
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $id }}-error" class="text-sm font-medium text-danger">{{ $message }}</p>
    @enderror
</div>

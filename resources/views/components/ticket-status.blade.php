@props(['status'])

@php
    $state = $status instanceof \BackedEnum ? $status->value : $status;
@endphp

<span @class([
    'badge',
    'bg-success-surface text-success' => $state === 'active',
    'bg-line text-muted' => $state === 'used',
    'bg-cream' => $state === 'transfer_pending',
])>
    {{ str($state)->replace('_', ' ')->title() }}
</span>

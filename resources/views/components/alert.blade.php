@props(['variant' => 'success'])

@php
    $variants = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-rose-200 bg-rose-50 text-rose-800',
    ];
@endphp

<div role="alert" {{ $attributes->class(['rounded-xl border px-4 py-3 text-sm', $variants[$variant]]) }}>
    {{ $slot }}
</div>

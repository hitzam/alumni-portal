@props(['user', 'size' => 'md'])
@php
    $classes = match ($size) {
        'sm' => 'size-8 text-xs',
        'lg' => 'size-13 text-base',
        default => 'size-10 text-sm',
    };
@endphp
<span {{ $attributes->class(['avatar', $classes]) }} aria-hidden="true">{{ $user?->initials() ?? '?' }}</span>

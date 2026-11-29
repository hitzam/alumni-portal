@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
@endphp
<span {{ $attributes->class(['chip', 'chip-'.$value]) }}>{{ $value === 'pending' ? 'Pending review' : ucfirst($value) }}</span>

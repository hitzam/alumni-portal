@props(['title', 'subtitle' => null])
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-[32px] leading-tight font-bold">{{ $title }}</h1>
        @if ($subtitle)
            <p class="muted mt-1.5 text-base">{{ $subtitle }}</p>
        @endif
    </div>
    @if (isset($actions))
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endif
</div>

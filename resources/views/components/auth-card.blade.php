@props(['title', 'subtitle' => null])
<x-layouts.app :title="$title">
    <div class="mx-auto w-full max-w-md">
        <div class="card flex flex-col gap-5 p-6 sm:p-8">
            <div>
                <h1 class="text-2xl font-bold">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="muted mt-1.5 text-[15px]">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>

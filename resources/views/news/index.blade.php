<x-layouts.app title="News">
    <x-page-header title="News" subtitle="Announcements from the HIMAFORKA board." />

    <div class="grid gap-5 md:grid-cols-2">
        @forelse ($news as $item)
            <article class="card flex flex-col overflow-hidden">
                @if ($item->cover_image)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('uploads')->url($item->cover_image) }}" alt="" class="aspect-[2/1] w-full object-cover">
                @endif
                <div class="flex flex-col gap-2 p-6">
                    <p class="muted text-[13px]">{{ $item->published_at->format('d M Y') }}</p>
                    <h2 class="text-xl font-bold"><a href="{{ route('news.show', $item) }}" class="text-ink no-underline hover:text-brand-600">{{ $item->title }}</a></h2>
                    @if ($item->excerpt)
                        <p class="muted text-[15px] leading-relaxed">{{ $item->excerpt }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="muted">No news yet.</p>
        @endforelse
    </div>

    {{ $news->links() }}
</x-layouts.app>

<x-layouts.app :title="$news->title">
    <article class="card mx-auto flex w-full max-w-3xl flex-col gap-5 p-6 sm:p-10">
        <a href="{{ route('news.index') }}" class="text-sm font-semibold">&larr; All news</a>
        <p class="muted text-sm">{{ $news->published_at->format('d M Y') }}</p>
        <h1 class="text-3xl leading-tight font-bold">{{ $news->title }}</h1>
        @if ($news->cover_image)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('uploads')->url($news->cover_image) }}" alt="" class="w-full rounded-xl">
        @endif
        {{-- Body is sanitised with HTMLPurifier when saved (News model). --}}
        <div class="prose-content">{!! $news->body !!}</div>
    </article>
</x-layouts.app>

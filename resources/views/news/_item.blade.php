<article class="border-t border-slate-100 pt-4">
    <p class="muted mb-1 text-[13px]">{{ $item->published_at->format('d M Y') }}</p>
    <h3 class="text-base leading-snug font-bold"><a href="{{ route('news.show', $item) }}" class="text-ink no-underline hover:text-brand-600">{{ $item->title }}</a></h3>
    @if ($item->excerpt)
        <p class="muted mt-1.5 text-sm leading-normal">{{ $item->excerpt }}</p>
    @endif
</article>

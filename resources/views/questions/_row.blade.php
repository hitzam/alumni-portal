<a href="{{ route('questions.show', $question) }}" class="block border-t border-slate-100 pt-4 text-ink no-underline hover:text-ink">
    <h3 class="text-base leading-snug font-bold hover:text-brand-600">{{ $question->title }}</h3>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        @foreach (($question->tags ?? []) as $tag)
            <span class="chip">{{ $tag }}</span>
        @endforeach
        <span class="muted text-[13px]">Asked by {{ $question->user->name }} · {{ $question->answers_count ? $question->answers_count.' '.str('answer')->plural($question->answers_count) : 'No answers yet' }}@unless ($compact ?? false) · {{ $question->created_at->diffForHumans() }}@endunless</span>
    </div>
</a>

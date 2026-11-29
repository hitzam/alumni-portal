<x-layouts.app :title="$question->title">
    <div class="flex flex-wrap items-start gap-6">
        <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-5">
            <a href="{{ route('questions.index') }}" class="text-sm font-semibold">&larr; All questions</a>

            <article class="card flex flex-col gap-4 p-6 sm:p-7">
                <div class="flex flex-wrap gap-2">
                    @foreach (($question->tags ?? []) as $tag)
                        <span class="chip">{{ $tag }}</span>
                    @endforeach
                    @unless ($question->isApproved())
                        <x-status-chip :status="$question->status" />
                    @endunless
                </div>
                <h1 class="text-[28px] leading-tight font-bold">{{ $question->title }}</h1>
                <div class="flex items-center gap-3">
                    <x-avatar :user="$question->user" class="bg-amber-100 text-amber-800" />
                    <div class="text-sm">
                        <div class="font-semibold"><a href="{{ route('members.show', $question->user) }}" class="text-ink">{{ $question->user->name }}</a> <span class="chip ml-1">{{ $question->user->roleLine() }}</span></div>
                        <div class="muted">Asked {{ $question->created_at->diffForHumans() }}</div>
                    </div>
                </div>
                @if ($question->rejection_reason)
                    <p class="text-sm"><strong>Reason:</strong> {{ $question->rejection_reason }}</p>
                @endif
                {{-- Sanitised with HTMLPurifier on save; @mentions are linked after. --}}
                <div class="prose-content text-base">{!! \App\Support\Html::linkMentions($question->body) !!}</div>
                <div class="flex flex-wrap items-center gap-2">
                    <livewire:report-button type="question" :target-id="$question->id" />
                    @can('delete', $question)
                        <form method="POST" action="{{ route('questions.destroy', $question) }}" onsubmit="return confirm('Delete this question and all answers?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-link text-red-700">Delete</button>
                        </form>
                    @endcan
                </div>
            </article>

            <livewire:question-thread :question="$question" />
        </div>

        <aside class="flex flex-[1_1_300px] flex-col gap-5">
            @php
                $mentors = \App\Models\User::query()->where('role', 'alumni')->where('status', 'approved')
                    ->where('open_to_mentoring', true)->inRandomOrder()->limit(5)->get();
            @endphp
            @if ($mentors->isNotEmpty())
                <section class="card flex flex-col gap-3 p-5">
                    <h2 class="text-base font-bold">Alumni open to mentoring</h2>
                    @foreach ($mentors as $mentor)
                        <div class="flex items-center gap-2.5 text-sm">
                            <x-avatar :user="$mentor" size="sm" />
                            <span class="min-w-0"><a href="{{ route('members.show', $mentor) }}" class="font-semibold text-ink">{{ $mentor->name }}</a> <span class="muted">{{ '@'.$mentor->username }}</span><br>
                                <span class="muted">{{ collect([$mentor->visible('position', auth()->user()), $mentor->visible('company', auth()->user())])->filter()->implode(' · ') ?: $mentor->roleLine() }}</span></span>
                        </div>
                    @endforeach
                </section>
            @endif
            <section class="card flex flex-col gap-2 p-5 text-sm leading-relaxed">
                <h2 class="text-base font-bold">Community guidelines</h2>
                <p class="muted">Be respectful and specific. Admins review new questions before they appear. Use Report to flag anything inappropriate.</p>
            </section>
        </aside>
    </div>
</x-layouts.app>

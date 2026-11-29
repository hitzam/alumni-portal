@php $user = auth()->user(); @endphp
<x-layouts.app title="Home">
    <section class="flex flex-wrap items-center gap-8 rounded-2xl bg-brand-800 p-6 text-white sm:p-10">
        <div class="flex flex-[1_1_420px] flex-col gap-3">
            <p class="text-sm font-semibold text-brand-400">{{ $user->roleLine() }}{{ $user->major ? ' · '.$user->major : '' }}</p>
            <h1 class="text-4xl leading-tight font-bold sm:text-[40px]">Welcome back, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h1>
            <p class="max-w-[52ch] text-[17px] leading-relaxed text-slate-300">
                @if ($user->isStudent())
                    Ask alumni for guidance, find internships and join association events.
                @else
                    Stay connected with fellow alumni, guide current students, and find your next opportunity.
                @endif
            </p>
            <div class="mt-2 flex flex-wrap gap-3">
                @can('create', \App\Models\Question::class)
                    <a href="{{ route('questions.create') }}" class="btn bg-white text-ink hover:bg-slate-100 hover:text-ink">Ask a question</a>
                @else
                    <a href="{{ route('questions.index') }}" class="btn bg-white text-ink hover:bg-slate-100 hover:text-ink">Answer a question</a>
                @endcan
                @can('create', \App\Models\JobPosting::class)
                    <a href="{{ route('jobs.create') }}" class="btn border-brand-300 text-white hover:bg-brand-900 hover:text-white">Post a job</a>
                @else
                    <a href="{{ route('jobs.index') }}" class="btn border-brand-300 text-white hover:bg-brand-900 hover:text-white">Browse jobs</a>
                @endcan
            </div>
        </div>
        <div class="flex flex-[1_1_340px] flex-col gap-3 rounded-xl bg-brand-900 p-5">
            <h2 class="text-base font-bold text-slate-200">Needs your attention</h2>
            @forelse ($notifications as $notification)
                <a href="{{ route('notifications.open', $notification->id) }}" class="block rounded-lg bg-brand-950 p-3 text-sm leading-normal text-slate-100 no-underline hover:text-white">{{ $notification->data['message'] ?? 'New notification' }}</a>
            @empty
                @if ($ownPending->isEmpty())
                    <p class="rounded-lg bg-brand-950 p-3 text-sm text-slate-300">You're all caught up.</p>
                @endif
            @endforelse
            @foreach ($ownPending as $item)
                @php
                    [$kind, $url] = match (true) {
                        $item instanceof \App\Models\JobPosting => ['job post', route('jobs.show', $item)],
                        $item instanceof \App\Models\Question => ['question', route('questions.show', $item)],
                        default => ['event', route('events.show', $item)],
                    };
                @endphp
                <a href="{{ $url }}" class="block rounded-lg bg-brand-950 p-3 text-sm leading-normal text-slate-100 no-underline hover:text-white">Your {{ $kind }} <strong>{{ $item->title }}</strong> is waiting for admin review.</a>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,340px),1fr))] gap-6">
        <section class="card flex flex-col gap-4 p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-xl font-bold">Latest news</h2>
                <a href="{{ route('news.index') }}" class="text-sm font-semibold">All news</a>
            </div>
            @forelse ($news as $item)
                @include('news._item', ['item' => $item])
            @empty
                <p class="muted text-sm">No news yet.</p>
            @endforelse
        </section>

        <section class="card flex flex-col gap-4 p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-xl font-bold">Upcoming events</h2>
                <a href="{{ route('events.index') }}" class="text-sm font-semibold">All events</a>
            </div>
            @forelse ($events as $event)
                @include('events._row', ['event' => $event])
            @empty
                <p class="muted text-sm">No upcoming events.</p>
            @endforelse
        </section>

        <section class="card flex flex-col gap-4 p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-xl font-bold">Ask Alumni</h2>
                <a href="{{ route('questions.index') }}" class="text-sm font-semibold">All questions</a>
            </div>
            @forelse ($questions as $question)
                @include('questions._row', ['question' => $question, 'compact' => true])
            @empty
                <p class="muted text-sm">No questions yet.</p>
            @endforelse
        </section>

        <section class="card flex flex-col gap-4 p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-xl font-bold">New jobs</h2>
                <a href="{{ route('jobs.index') }}" class="text-sm font-semibold">Job board</a>
            </div>
            @forelse ($jobs as $job)
                <a href="{{ route('jobs.show', $job) }}" class="flex items-center gap-3.5 border-t border-slate-100 pt-4 text-ink no-underline hover:text-ink">
                    <span class="flex size-11 flex-none items-center justify-center rounded-lg bg-slate-100 font-bold text-slate-700" aria-hidden="true">{{ mb_substr($job->company, 0, 1) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold">{{ $job->title }}</span>
                        <span class="muted mt-0.5 block text-sm">{{ $job->company }} · {{ $job->location }}</span>
                    </span>
                    <span class="chip">{{ $job->employment_type->getLabel() }}</span>
                </a>
            @empty
                <p class="muted text-sm">No open jobs right now.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>

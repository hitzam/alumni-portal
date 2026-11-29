<x-layouts.app title="Job board">
    <x-page-header title="Job board" subtitle="Openings shared by alumni. Every post is reviewed by an admin and closes automatically after its deadline.">
        @can('create', \App\Models\JobPosting::class)
            <x-slot:actions>
                <a href="{{ route('jobs.create') }}" class="btn btn-primary">+ Post a job</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <form method="GET" action="{{ route('jobs.index') }}" role="search" class="flex flex-wrap gap-3">
        @if ($type)<input type="hidden" name="type" value="{{ $type->value }}">@endif
        <label class="sr-only" for="job-search">Search jobs</label>
        <input id="job-search" class="input max-w-md flex-1" type="search" name="q" value="{{ $q }}" placeholder="Title, company or keyword">
        <button type="submit" class="btn btn-secondary">Search</button>
    </form>

    <div role="group" aria-label="Filter by job type" class="flex flex-wrap gap-2">
        <a href="{{ route('jobs.index', array_filter(['q' => $q])) }}" @class(['btn min-h-10 rounded-full text-sm', 'btn-primary' => ! $type, 'btn-secondary' => $type]) @if (! $type) aria-current="true" @endif>All</a>
        @foreach (\App\Enums\EmploymentType::cases() as $case)
            <a href="{{ route('jobs.index', array_filter(['type' => $case->value, 'q' => $q])) }}" @class(['btn min-h-10 rounded-full text-sm', 'btn-primary' => $type === $case, 'btn-secondary' => $type !== $case]) @if ($type === $case) aria-current="true" @endif>{{ $case->getLabel() }}</a>
        @endforeach
    </div>

    @foreach ($mine as $item)
        <div class="card flex flex-wrap items-center gap-3 border-amber-200 bg-amber-50 px-5 py-4">
            @if ($item->isApproved())
                <span class="chip">Closed</span>
            @else
                <x-status-chip :status="$item->status" />
            @endif
            <span class="flex-[1_1_300px] text-sm">Your post <strong>{{ $item->title }} at {{ $item->company }}</strong>
                @if ($item->isPending()) is visible only to you until an admin approves it.
                @elseif ($item->isApproved()) passed its deadline and is no longer listed.
                @else was not approved.@if ($item->rejection_reason) Reason: {{ $item->rejection_reason }}@endif
                @endif
            </span>
            <a href="{{ route('jobs.edit', $item) }}" class="text-sm font-semibold">Edit post</a>
        </div>
    @endforeach

    <div class="flex flex-col gap-3">
        @forelse ($jobs as $job)
            <article class="card flex flex-wrap items-center gap-4 p-5">
                <span class="flex size-13 flex-none items-center justify-center rounded-[10px] bg-slate-100 text-lg font-bold text-slate-700" aria-hidden="true">{{ mb_substr($job->company, 0, 1) }}</span>
                <div class="flex min-w-0 flex-[1_1_320px] flex-col gap-1.5">
                    <h2 class="text-lg font-bold">{{ $job->title }}</h2>
                    <p class="muted text-sm">{{ $job->company }} · {{ $job->location }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="chip">{{ $job->employment_type->getLabel() }}</span>
                        <span class="muted text-[13px]">Posted by {{ $job->user->name }}{{ $job->user->graduation_year ? ' ('.$job->user->graduation_year.')' : '' }}</span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <span class="muted text-[13px]">Closes {{ $job->deadline->format('d M Y') }}</span>
                    <a href="{{ route('jobs.show', $job) }}" class="btn btn-secondary">View &amp; apply</a>
                </div>
            </article>
        @empty
            <p class="muted card p-8 text-center">No openings{{ $type ? ' of this type' : '' }} right now.</p>
        @endforelse
    </div>

    {{ $jobs->links() }}
</x-layouts.app>

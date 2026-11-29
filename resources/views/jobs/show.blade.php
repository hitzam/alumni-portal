<x-layouts.app :title="$job->title">
    <a href="{{ route('jobs.index') }}" class="text-sm font-semibold">&larr; Job board</a>

    <div class="flex flex-wrap items-start gap-6">
        <article class="card flex min-w-0 flex-[999_1_600px] flex-col gap-5 p-6 sm:p-8">
            @if (! $job->isApproved())
                <x-status-chip :status="$job->status" class="self-start" />
                @if ($job->rejection_reason)<p class="text-sm"><strong>Reason:</strong> {{ $job->rejection_reason }}</p>@endif
            @elseif ($job->isExpired())
                <span class="chip self-start">Closed</span>
            @endif
            <div>
                <h1 class="text-3xl leading-tight font-bold">{{ $job->title }}</h1>
                <p class="muted mt-2 text-base">{{ $job->company }} · {{ $job->location }} · {{ $job->employment_type->getLabel() }}</p>
            </div>
            {{-- Description is sanitised with HTMLPurifier when saved (JobPosting model). --}}
            <div class="prose-content">{!! $job->description !!}</div>
            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                <livewire:report-button type="job" :target-id="$job->id" />
                @can('update', $job)
                    <a href="{{ route('jobs.edit', $job) }}" class="btn-link">Edit</a>
                @endcan
                @can('delete', $job)
                    <form method="POST" action="{{ route('jobs.destroy', $job) }}" onsubmit="return confirm('Delete this job post?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-link text-red-700">Delete</button>
                    </form>
                @endcan
            </div>
        </article>

        <aside class="card flex flex-[1_1_280px] flex-col gap-4 p-6">
            <p class="text-sm"><span class="muted">Apply before</span><br><strong class="text-lg">{{ $job->deadline->format('d F Y') }}</strong></p>
            @if ($job->apply_url)
                <a href="{{ $job->apply_url }}" class="btn btn-primary" target="_blank" rel="noopener nofollow">Apply on company site</a>
            @endif
            @if ($job->apply_email)
                <a href="mailto:{{ $job->apply_email }}?subject={{ rawurlencode('Application: '.$job->title) }}" class="btn btn-secondary">Apply by email</a>
            @endif
            <div class="flex items-center gap-3 border-t border-slate-100 pt-4 text-sm">
                <x-avatar :user="$job->user" />
                <span>Shared by <a href="{{ route('members.show', $job->user) }}">{{ $job->user->name }}</a><br><span class="muted">{{ $job->user->roleLine() }}</span></span>
            </div>
        </aside>
    </div>
</x-layouts.app>

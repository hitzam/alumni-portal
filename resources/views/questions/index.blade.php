<x-layouts.app title="Ask Alumni">
    <x-page-header title="Ask Alumni" subtitle="Students ask, alumni answer. Type @username in an answer to bring someone in.">
        @can('create', \App\Models\Question::class)
            <x-slot:actions>
                <a href="{{ route('questions.create') }}" class="btn btn-primary">+ Ask a question</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    @foreach ($mine as $item)
        <div class="card flex flex-wrap items-center gap-3 border-amber-200 bg-amber-50 px-5 py-4">
            <x-status-chip :status="$item->status" />
            <span class="flex-[1_1_300px] text-sm">Your question <strong>{{ $item->title }}</strong>
                {{ $item->isPending() ? 'will appear once an admin approves it.' : 'was not approved.' }}
                @if ($item->rejection_reason) Reason: {{ $item->rejection_reason }} @endif
            </span>
            <a href="{{ route('questions.show', $item) }}" class="text-sm font-semibold">View</a>
        </div>
    @endforeach

    <form method="GET" action="{{ route('questions.index') }}" role="search" class="card grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] items-end gap-4 p-5">
        <label class="field sm:col-span-2">Search
            <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Keywords">
        </label>
        <label class="field">Topic
            <select class="input" name="tag" onchange="this.form.submit()">
                <option value="">All topics</option>
                @foreach (\App\Models\Question::TAGS as $option)
                    <option value="{{ $option }}" @selected($tag === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn btn-secondary">Search</button>
    </form>

    <section class="card flex flex-col gap-4 p-6">
        @forelse ($questions as $question)
            @include('questions._row', ['question' => $question])
        @empty
            <p class="muted py-8 text-center">No questions found.</p>
        @endforelse
    </section>

    {{ $questions->links() }}
</x-layouts.app>

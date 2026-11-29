<div class="flex flex-col gap-6">
    <form role="search" wire:submit.prevent class="card grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] items-end gap-4 p-5">
        <label class="field sm:col-span-2">Search
            <input class="input" type="search" wire:model.live.debounce.400ms="search" placeholder="Name, company or position">
        </label>
        <label class="field">Graduation year
            <select class="input" wire:model.live="year">
                <option value="">All years</option>
                @foreach ($this->filterOptions['years'] as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">Major
            <select class="input" wire:model.live="major">
                <option value="">All majors</option>
                @foreach ($this->filterOptions['majors'] as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">Company
            <select class="input" wire:model.live="company">
                <option value="">All companies</option>
                @foreach ($this->filterOptions['companies'] as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">City
            <select class="input" wire:model.live="city">
                <option value="">All cities</option>
                @foreach ($this->filterOptions['cities'] as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex min-h-11 items-center gap-2 text-sm font-medium">
            <input type="checkbox" wire:model.live="mentors" class="size-4 accent-brand-600"> Open to mentoring
        </label>
    </form>

    <div class="flex items-center justify-between gap-3 text-sm">
        <p class="muted" role="status" wire:loading.remove>{{ $members->total() }} {{ str('member')->plural($members->total()) }} found</p>
        <p class="muted" wire:loading>Searching…</p>
        @if ($search || $year || $major || $company || $city || $mentors)
            <button type="button" class="btn-link" wire:click="clearFilters">Clear filters</button>
        @endif
    </div>

    <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,320px),1fr))] gap-5">
        @forelse ($members as $member)
            @php
                $position = $member->visible('position', $viewer);
                $company = $member->visible('company', $viewer);
                $city = $member->visible('city', $viewer);
            @endphp
            <article class="card flex flex-col gap-3.5 p-5" wire:key="member-{{ $member->id }}">
                <div class="flex items-center gap-3.5">
                    <x-avatar :user="$member" size="lg" />
                    <div class="min-w-0">
                        <h2 class="text-[17px] font-bold">{{ $member->name }}</h2>
                        <p class="muted mt-0.5 text-sm">Class of {{ $member->graduation_year }} · {{ $member->major }}</p>
                    </div>
                </div>
                <div class="flex flex-col gap-1.5 text-sm">
                    @if ($position || $company)
                        <span>@if ($position)<strong class="font-semibold">{{ $position }}</strong>@endif{{ $position && $company ? ' at ' : '' }}{{ $company }}</span>
                    @endif
                    @if ($city)<span class="muted">{{ $city }}</span>@endif
                    @if ($member->open_to_mentoring)<span class="chip self-start bg-brand-50 text-brand-600">Open to mentoring</span>@endif
                </div>
                <div class="mt-auto flex gap-2">
                    <a href="{{ route('members.show', $member) }}" class="btn btn-secondary flex-1">View profile</a>
                    @if ($email = $member->visible('email', $viewer))
                        <a href="mailto:{{ $email }}" class="btn btn-primary flex-1">Email</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="muted card col-span-full p-8 text-center">No members match these filters.</p>
        @endforelse
    </div>

    {{ $members->links() }}
</div>

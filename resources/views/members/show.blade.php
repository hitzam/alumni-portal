<x-layouts.app :title="$member->name">
    <a href="{{ route('members.index') }}" class="text-sm font-semibold">&larr; Directory</a>

    <article class="card flex max-w-3xl flex-col gap-6 p-6 sm:p-8">
        <div class="flex flex-wrap items-center gap-4">
            <x-avatar :user="$member" class="size-16 text-xl" />
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-bold">{{ $member->name }}</h1>
                <p class="muted">{{ '@'.$member->username }} · {{ $member->roleLine() }}{{ $member->major ? ' · '.$member->major : '' }}</p>
            </div>
            @if ($viewer->is($member))
                <a href="{{ route('profile.edit') }}" class="btn btn-secondary">Edit profile</a>
            @endif
        </div>

        @if ($viewer->is($member))
            <p class="rounded-lg bg-slate-50 p-3 text-sm">You see every field. Other members only see the fields you made public.</p>
        @endif

        @if ($bio = $member->visible('bio', $viewer))
            <p class="text-[15px] leading-relaxed whitespace-pre-line">{{ $bio }}</p>
        @endif

        <dl class="grid gap-4 text-[15px] sm:grid-cols-2">
            @foreach ([
                'position' => 'Position',
                'company' => 'Company',
                'city' => 'City',
                'email' => 'Email',
                'phone' => 'Phone',
                'linkedin_url' => 'LinkedIn',
            ] as $field => $label)
                @if (filled($value = $member->visible($field, $viewer)))
                    <div>
                        <dt class="muted text-[13px] font-semibold">{{ $label }}</dt>
                        <dd class="break-words">
                            @if ($field === 'email')
                                <a href="mailto:{{ $value }}">{{ $value }}</a>
                            @elseif ($field === 'linkedin_url')
                                <a href="{{ $value }}" target="_blank" rel="noopener nofollow">{{ $value }}</a>
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    </div>
                @endif
            @endforeach
        </dl>

        <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
            @if ($member->open_to_mentoring)
                <span class="chip bg-brand-50 text-brand-600">Open to mentoring</span>
            @endif
            @unless ($viewer->is($member))
                <livewire:report-button type="member" :target-id="$member->id" />
            @endunless
        </div>
    </article>
</x-layouts.app>

@php $editing = $job->exists; @endphp
<x-layouts.app :title="$editing ? 'Edit job post' : 'Post a job'">
    <x-page-header :title="$editing ? 'Edit job post' : 'Post a job'" :subtitle="auth()->user()->isAdmin() ? 'Admin posts are published immediately.' : 'An admin reviews every post. Edited posts go back for review.'" />

    <form method="POST" action="{{ $editing ? route('jobs.update', $job) : route('jobs.store') }}" class="card flex max-w-3xl flex-col gap-4 p-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="field">Job title
                <input class="input" type="text" name="title" value="{{ old('title', $job->title) }}" required maxlength="255">
                @error('title') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Company
                <input class="input" type="text" name="company" value="{{ old('company', $job->company) }}" required maxlength="150">
                @error('company') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Location
                <input class="input" type="text" name="location" value="{{ old('location', $job->location) }}" required maxlength="150" placeholder="City, or Remote">
                @error('location') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Type
                <select class="input" name="employment_type" required>
                    @foreach (\App\Enums\EmploymentType::cases() as $case)
                        <option value="{{ $case->value }}" @selected(old('employment_type', $job->employment_type?->value) === $case->value)>{{ $case->getLabel() }}</option>
                    @endforeach
                </select>
                @error('employment_type') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Application link
                <input class="input" type="url" name="apply_url" value="{{ old('apply_url', $job->apply_url) }}" maxlength="255" placeholder="https://">
                @error('apply_url') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">…or application email
                <input class="input" type="email" name="apply_email" value="{{ old('apply_email', $job->apply_email) }}" maxlength="255">
                @error('apply_email') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Deadline <span class="font-normal text-slate-500">The post closes automatically after this date</span>
                <input class="input" type="date" name="deadline" value="{{ old('deadline', $job->deadline?->toDateString()) }}" min="{{ today()->toDateString() }}" required>
                @error('deadline') <span class="error">{{ $message }}</span> @enderror
            </label>
        </div>
        <label class="field">Description
            <textarea class="input" name="description" rows="10" required maxlength="10000">{{ old('description', $editing ? strip_tags(str_replace(['</p>', '<br />', '<br>'], ["\n\n", "\n", "\n"], $job->description)) : '') }}</textarea>
            @error('description') <span class="error">{{ $message }}</span> @enderror
        </label>
        <div class="flex justify-end gap-2">
            <a href="{{ $editing ? route('jobs.show', $job) : route('jobs.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Submit for review' }}</button>
        </div>
    </form>
</x-layouts.app>

<x-layouts.app title="Create an event">
    <x-page-header title="Create an event" :subtitle="auth()->user()->isAdmin() ? 'Admin events are published immediately.' : 'An admin reviews alumni events before they appear on the portal.'" />

    <form method="POST" action="{{ route('events.store') }}" class="card flex max-w-3xl flex-col gap-4 p-6">
        @csrf
        <label class="field">Title
            <input class="input" type="text" name="title" value="{{ old('title') }}" required maxlength="255">
            @error('title') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Location <span class="font-normal text-slate-500">Venue address, or "Online"</span>
            <input class="input" type="text" name="location" value="{{ old('location') }}" required maxlength="255">
            @error('location') <span class="error">{{ $message }}</span> @enderror
        </label>
        <div class="grid gap-4 sm:grid-cols-3">
            <label class="field">Starts
                <input class="input" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required>
                @error('starts_at') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Ends (optional)
                <input class="input" type="datetime-local" name="ends_at" value="{{ old('ends_at') }}">
                @error('ends_at') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Capacity (optional)
                <input class="input" type="number" name="capacity" value="{{ old('capacity') }}" min="1">
                @error('capacity') <span class="error">{{ $message }}</span> @enderror
            </label>
        </div>
        <label class="field">Description
            <textarea class="input" name="description" rows="8" required maxlength="10000">{{ old('description') }}</textarea>
            @error('description') <span class="error">{{ $message }}</span> @enderror
        </label>
        <div class="flex justify-end gap-2">
            <a href="{{ route('events.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Submit event</button>
        </div>
    </form>
</x-layouts.app>

<x-layouts.app title="Edit profile">
    <x-page-header title="Profile &amp; privacy" subtitle="Your name, graduation year and major are always visible to signed-in members. You choose the rest." />

    <form method="POST" action="{{ route('profile.update') }}" class="flex max-w-3xl flex-col gap-6">
        @csrf @method('PUT')

        <section class="card flex flex-col gap-4 p-6">
            <h2 class="text-lg font-bold">About you</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="field">Full name
                    <input class="input" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
                    @error('name') <span class="error">{{ $message }}</span> @enderror
                </label>
                <div class="field">Username
                    <p class="input flex items-center bg-slate-50 text-slate-600">{{ '@'.$user->username }}</p>
                </div>
                <label class="field">Graduation year
                    <input class="input" type="number" name="graduation_year" value="{{ old('graduation_year', $user->graduation_year) }}" min="1980" max="{{ now()->year + 7 }}" required>
                    @error('graduation_year') <span class="error">{{ $message }}</span> @enderror
                </label>
                <label class="field">Major
                    <input class="input" type="text" name="major" value="{{ old('major', $user->major) }}" required maxlength="100">
                    @error('major') <span class="error">{{ $message }}</span> @enderror
                </label>
            </div>
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="hidden" name="open_to_mentoring" value="0">
                <input type="checkbox" name="open_to_mentoring" value="1" @checked(old('open_to_mentoring', $user->open_to_mentoring)) class="size-4 accent-brand-600">
                I'm open to mentoring students
            </label>
        </section>

        <section class="card flex flex-col gap-4 p-6">
            <div>
                <h2 class="text-lg font-bold">Details and who can see them</h2>
                <p class="muted mt-1 text-sm">Tick "Public" to show a field to other members. Hidden fields are never shown or searchable.</p>
            </div>
            @php
                $fields = [
                    'company' => ['Company', 'text', 150, 'organization'],
                    'position' => ['Position', 'text', 150, 'organization-title'],
                    'city' => ['City', 'text', 100, 'address-level2'],
                    'email' => ['Email', 'email', 255, 'email'],
                    'phone' => ['Phone', 'tel', 30, 'tel'],
                    'linkedin_url' => ['LinkedIn URL', 'url', 255, 'url'],
                ];
            @endphp
            @foreach ($fields as $field => [$label, $type, $max, $autocomplete])
                <div class="grid items-end gap-3 sm:grid-cols-[1fr_auto]">
                    <label class="field">{{ $label }}
                        <input class="input" type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $user->{$field}) }}" maxlength="{{ $max }}" autocomplete="{{ $autocomplete }}" @if ($field === 'email') required @endif>
                        @error($field) <span class="error">{{ $message }}</span> @enderror
                    </label>
                    <label class="flex min-h-11 items-center gap-2 text-sm font-medium">
                        <input type="checkbox" name="privacy[{{ $field }}]" value="1" @checked(old("privacy.$field", $user->isVisible($field))) class="size-4 accent-brand-600">
                        Public
                    </label>
                </div>
            @endforeach
            @if ($errors->has('email') === false)
                <p class="muted text-[13px]">Changing your email asks you to verify the new address.</p>
            @endif
            <div class="grid items-start gap-3 sm:grid-cols-[1fr_auto]">
                <label class="field">Short bio
                    <textarea class="input" name="bio" rows="4" maxlength="2000">{{ old('bio', $user->bio) }}</textarea>
                    @error('bio') <span class="error">{{ $message }}</span> @enderror
                </label>
                <label class="flex min-h-11 items-center gap-2 pt-6 text-sm font-medium">
                    <input type="checkbox" name="privacy[bio]" value="1" @checked(old('privacy.bio', $user->isVisible('bio'))) class="size-4 accent-brand-600">
                    Public
                </label>
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">Save profile</button>
        </div>
    </form>

    <form method="POST" action="{{ route('user-password.update') }}" class="card flex max-w-3xl flex-col gap-4 p-6">
        @csrf @method('PUT')
        <h2 class="text-lg font-bold">Change password</h2>
        @if (session('status') === 'password-updated')
            <p role="status" class="text-sm font-medium text-green-800">Password changed.</p>
        @endif
        <div class="grid gap-4 sm:grid-cols-3">
            <label class="field">Current password
                <input class="input" type="password" name="current_password" required autocomplete="current-password">
                @error('current_password', 'updatePassword') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">New password
                <input class="input" type="password" name="password" required autocomplete="new-password">
                @error('password', 'updatePassword') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Confirm
                <input class="input" type="password" name="password_confirmation" required autocomplete="new-password">
            </label>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="btn btn-secondary">Change password</button>
        </div>
    </form>
</x-layouts.app>

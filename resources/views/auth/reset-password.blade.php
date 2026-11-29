<x-auth-card title="Choose a new password">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label class="field">Email
            <input class="input" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="email">
            @error('email') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">New password
            <input class="input" type="password" name="password" required autocomplete="new-password">
            @error('password') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Confirm new password
            <input class="input" type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button type="submit" class="btn btn-primary">Save password</button>
    </form>
</x-auth-card>

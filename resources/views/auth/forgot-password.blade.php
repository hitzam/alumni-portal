<x-auth-card title="Reset your password" subtitle="Enter your email and we will send you a reset link.">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <label class="field">Email
            <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            @error('email') <span class="error">{{ $message }}</span> @enderror
        </label>
        <button type="submit" class="btn btn-primary">Send reset link</button>
    </form>
    <a href="{{ route('login') }}" class="text-sm">Back to sign in</a>
</x-auth-card>

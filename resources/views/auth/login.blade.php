<x-auth-card title="Sign in" subtitle="Welcome back to the HIMAFORKA alumni portal.">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf
        <label class="field">Email
            <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            @error('email') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Password
            <input class="input" type="password" name="password" required autocomplete="current-password">
            @error('password') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" class="size-4 accent-brand-600"> Keep me signed in
        </label>
        <button type="submit" class="btn btn-primary">Sign in</button>
    </form>
    <div class="flex flex-wrap justify-between gap-2 text-sm">
        <a href="{{ route('password.request') }}">Forgot your password?</a>
        <a href="{{ route('register') }}">Create an account</a>
    </div>
</x-auth-card>

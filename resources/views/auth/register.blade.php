<x-auth-card title="Join the portal" subtitle="An admin checks every registration to confirm you are a HIMAFORKA student or alumnus.">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4" x-data="{ role: '{{ old('role', 'alumni') }}' }">
        @csrf
        <fieldset class="field">
            <legend class="mb-1.5">I am</legend>
            <div class="grid grid-cols-2 gap-2">
                <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 text-[15px] font-medium has-checked:border-brand-600 has-checked:bg-brand-50">
                    <input type="radio" name="role" value="alumni" x-model="role" class="accent-brand-600"> An alumnus
                </label>
                <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 text-[15px] font-medium has-checked:border-brand-600 has-checked:bg-brand-50">
                    <input type="radio" name="role" value="student" x-model="role" class="accent-brand-600"> A student
                </label>
            </div>
            @error('role') <span class="error">{{ $message }}</span> @enderror
        </fieldset>
        <label class="field">Full name
            <input class="input" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
            @error('name') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Username <span class="font-normal text-slate-500">Others mention you as @username</span>
            <input class="input" type="text" name="username" value="{{ old('username') }}" required pattern="[A-Za-z0-9_.]{3,30}" autocomplete="username">
            @error('username') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Email
            <input class="input" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            @error('email') <span class="error">{{ $message }}</span> @enderror
        </label>
        <div class="grid grid-cols-2 gap-3">
            <label class="field"><span x-text="role === 'student' ? 'Expected graduation' : 'Graduation year'">Graduation year</span>
                <input class="input" type="number" name="graduation_year" value="{{ old('graduation_year') }}" min="1980" max="{{ now()->year + 7 }}" required>
                @error('graduation_year') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">Student ID (NIM)
                <input class="input" type="text" name="student_id" value="{{ old('student_id') }}" maxlength="30">
                @error('student_id') <span class="error">{{ $message }}</span> @enderror
            </label>
        </div>
        <label class="field">Major
            <input class="input" type="text" name="major" value="{{ old('major') }}" required maxlength="100">
            @error('major') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Password
            <input class="input" type="password" name="password" required autocomplete="new-password">
            @error('password') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Confirm password
            <input class="input" type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button type="submit" class="btn btn-primary">Create account</button>
    </form>
    <p class="text-sm">Already a member? <a href="{{ route('login') }}">Sign in</a></p>
</x-auth-card>

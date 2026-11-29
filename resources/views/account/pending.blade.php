<x-layouts.app title="Waiting for approval">
    <div class="mx-auto w-full max-w-xl">
        <div class="card flex flex-col gap-4 p-6 sm:p-8">
            @if ($user->status->value === 'rejected')
                <x-status-chip status="rejected" class="self-start" />
                <h1 class="text-2xl font-bold">Your registration was not approved</h1>
                <p class="muted">An admin could not verify that you are a HIMAFORKA student or alumnus.</p>
                @if ($user->rejection_reason)
                    <p class="rounded-lg bg-slate-50 p-3 text-sm"><strong>Reason:</strong> {{ $user->rejection_reason }}</p>
                @endif
                <p class="muted text-sm">If you think this is a mistake, update your profile details and contact the association.</p>
            @else
                <x-status-chip status="pending" class="self-start" />
                <h1 class="text-2xl font-bold">Thanks, {{ $user->name }}. You're almost in.</h1>
                <p class="muted">An admin is checking your registration as <strong>{{ $user->roleLine() }}</strong>, {{ $user->major }}. You'll get an email once it's approved.</p>
                <p class="muted text-sm">Meanwhile, you can fill in your profile so classmates can find you.</p>
            @endif
            <a href="{{ route('profile.edit') }}" class="btn btn-primary self-start">Complete my profile</a>
        </div>
    </div>
</x-layouts.app>

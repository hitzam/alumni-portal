<x-auth-card title="Check your email" subtitle="We sent a verification link to {{ auth()->user()->email }}. Click it to continue.">
    @if (session('status') === 'verification-link-sent')
        <p role="status" class="text-sm font-medium text-green-800">A new verification link is on its way.</p>
    @endif
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-secondary w-full">Send the link again</button>
    </form>
</x-auth-card>

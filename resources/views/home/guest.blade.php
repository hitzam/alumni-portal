<x-layouts.app>
    <section class="flex flex-wrap items-center gap-8 rounded-2xl bg-brand-800 p-6 text-white sm:p-10">
        <div class="flex flex-[1_1_420px] flex-col gap-3">
            <p class="text-sm font-semibold text-brand-400">HIMAFORKA alumni &amp; students</p>
            <h1 class="text-4xl leading-tight font-bold sm:text-[40px]">Stay connected with the HIMAFORKA community</h1>
            <p class="max-w-[52ch] text-[17px] leading-relaxed text-slate-300">Find classmates, guide current students, share job openings and join association events.</p>
            <div class="mt-2 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('account.pending') }}" class="btn bg-white text-ink hover:bg-slate-100 hover:text-ink">Check my registration</a>
                @else
                    <a href="{{ route('register') }}" class="btn bg-white text-ink hover:bg-slate-100 hover:text-ink">Join the portal</a>
                    <a href="{{ route('login') }}" class="btn border-brand-300 text-white hover:bg-brand-900 hover:text-white">Sign in</a>
                @endauth
            </div>
        </div>
        <img src="{{ asset('images/himaforka-logo.png') }}" alt="" class="mx-auto size-40 flex-none rounded-full bg-white object-cover sm:size-52">
    </section>

    <div class="grid gap-6 md:grid-cols-3">
        @foreach ([
            ['Member directory', 'Search alumni by graduation year, major, company or city. Every member chooses what is visible.'],
            ['Ask Alumni', 'Students ask about careers, internships and further study. Alumni answer from experience.'],
            ['Jobs & events', 'Openings shared by alumni and association events, reviewed by admins before they go live.'],
        ] as [$heading, $text])
            <div class="card p-6">
                <h2 class="text-lg font-bold">{{ $heading }}</h2>
                <p class="muted mt-2 text-[15px] leading-relaxed">{{ $text }}</p>
            </div>
        @endforeach
    </div>

    @if ($news->isNotEmpty())
        <section class="card flex flex-col gap-4 p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-xl font-bold">Latest news</h2>
                <a href="{{ route('news.index') }}" class="text-sm font-semibold">All news</a>
            </div>
            @foreach ($news as $item)
                @include('news._item', ['item' => $item])
            @endforeach
        </section>
    @endif
</x-layouts.app>

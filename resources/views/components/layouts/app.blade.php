@props(['title' => null])
@php
    $user = auth()->user();
    $member = $user && $user->isApproved() && $user->hasVerifiedEmail();
    $nav = [
        ['Home', 'home', 'home'],
        ['Directory', 'members.index', 'members.*'],
        ['Events', 'events.index', 'events.*'],
        ['Jobs', 'jobs.index', 'jobs.*'],
        ['Ask Alumni', 'questions.index', 'questions.*'],
        ['News', 'news.index', 'news.*'],
    ];
    $unread = $member ? $user->unreadNotifications()->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|space-grotesk:500,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen">
<div class="flex min-h-screen flex-col">
    <header class="border-b border-slate-200 bg-white" x-data="{ menu: false }">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-x-10 gap-y-3 px-4 py-4 sm:px-8 sm:py-5">
            <a href="{{ route('home') }}" class="flex items-center gap-3.5 text-ink no-underline hover:text-ink">
                <img src="{{ asset('images/himaforka-logo.png') }}" alt="HIMAFORKA logo" class="size-12 rounded-full bg-white object-cover sm:size-14">
                <span class="font-display text-lg font-bold sm:text-[22px]">Portal Alumni HIMAFORKA</span>
            </a>

            @if ($member)
                <button type="button" class="btn-secondary btn ml-auto px-3 lg:hidden" @click="menu = !menu" :aria-expanded="menu" aria-controls="main-nav">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span class="sr-only">Menu</span>
                </button>
                <nav id="main-nav" aria-label="Main" class="w-full flex-col gap-1 lg:flex lg:w-auto lg:flex-1 lg:flex-row lg:flex-wrap" :class="menu ? 'flex' : 'hidden'">
                    @foreach ($nav as [$label, $route, $pattern])
                        <a href="{{ route($route) }}" @class(['nav-link', 'active' => request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    @if ($user->isAdmin())
                        <a href="{{ url('/admin') }}" class="nav-link">Admin</a>
                    @endif
                </nav>
                <div class="flex items-center gap-2">
                    <a href="{{ route('notifications.index') }}" class="btn-secondary btn relative size-11 px-0" aria-label="Notifications{{ $unread ? ', '.$unread.' new' : '' }}">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        @if ($unread)
                            <span class="absolute top-1.5 right-1.5 size-2.5 rounded-full bg-red-600"></span>
                        @endif
                    </a>
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" class="avatar size-10 cursor-pointer border-0 bg-brand-100 text-sm text-brand-900" @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                            {{ $user->initials() }}<span class="sr-only">Account menu for {{ $user->name }}</span>
                        </button>
                        <div x-cloak x-show="open" x-transition class="absolute right-0 z-20 mt-2 w-56 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                            <p class="border-b border-slate-100 px-4 py-2 text-sm"><strong>{{ $user->name }}</strong><br><span class="muted">{{ '@'.$user->username }}</span></p>
                            <a href="{{ route('members.show', $user) }}" class="block px-4 py-2.5 text-sm text-ink no-underline hover:bg-slate-50">My profile</a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2.5 text-sm text-ink no-underline hover:bg-slate-50">Edit profile &amp; privacy</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full cursor-pointer px-4 py-2.5 text-left text-sm hover:bg-slate-50">Sign out</button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <nav aria-label="Main" class="flex flex-1 flex-wrap gap-1">
                    <a href="{{ route('news.index') }}" @class(['nav-link', 'active' => request()->routeIs('news.*')])>News</a>
                </nav>
                <div class="flex items-center gap-2">
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary">Sign out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-secondary">Sign in</a>
                        <a href="{{ route('register') }}" class="btn btn-primary">Join</a>
                    @endauth
                </div>
            @endif
        </div>
    </header>

    <main class="container-page flex flex-1 flex-col gap-8 pt-8 pb-16">
        @if (session('status'))
            <p role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('status') }}</p>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="container-page muted flex flex-wrap justify-between gap-3 py-6 text-sm">
            <span>&copy; {{ now()->year }} HIMAFORKA</span>
            @if (config('portal.contact_email'))
                <span>Questions? Contact <a href="mailto:{{ config('portal.contact_email') }}">{{ config('portal.contact_email') }}</a></span>
            @endif
        </div>
    </footer>
</div>
@livewireScripts
</body>
</html>

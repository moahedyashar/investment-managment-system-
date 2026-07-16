@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title . ' · ' : '' }}{{ config('app.name', 'Investor Portal') }}</title>

    {{-- Set the colour scheme before paint to avoid a flash of the wrong theme. --}}
    <script>
        (function () {
            const stored = localStorage.getItem('ims-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (stored === 'dark' || (!stored && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full min-h-screen">
    <div
        x-data="{
            dark: document.documentElement.classList.contains('dark'),
            toggle() {
                this.dark = !this.dark;
                document.documentElement.classList.toggle('dark', this.dark);
                localStorage.setItem('ims-theme', this.dark ? 'dark' : 'light');
            }
        }"
        class="flex min-h-screen flex-col"
    >
        <header class="border-b border-slate-200 bg-white dark:border-navy-800 dark:bg-navy-900">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ route('portal.home') }}" class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-navy-700 text-sm font-bold text-white">IM</span>
                    <span class="text-base font-semibold tracking-tight text-navy-900 dark:text-white">
                        {{ config('app.name') }}
                    </span>
                </a>

                <div class="flex items-center gap-2">
                    {{ $actions ?? '' }}

                    @auth
                        @php($unread = auth()->user()->unreadNotifications()->count())
                        <a href="{{ route('portal.notifications') }}" class="relative ims-btn-secondary !px-2.5 !py-2" title="Notifications" aria-label="Notifications">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            @if ($unread > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent-500 px-1 text-[10px] font-bold text-navy-950">{{ $unread > 9 ? '9+' : $unread }}</span>
                            @endif
                        </a>
                        <span class="hidden text-sm font-medium text-slate-600 dark:text-slate-300 sm:inline">
                            {{ auth()->user()->name }}
                        </span>
                        <form method="POST" action="{{ route('portal.logout') }}">
                            @csrf
                            <button type="submit" class="ims-btn-secondary !px-3 !py-2">Sign out</button>
                        </form>
                    @else
                        <a href="{{ route('portal.login') }}" class="ims-btn-secondary !px-3 !py-2">Sign in</a>
                    @endauth

                    {{-- Dark-mode toggle --}}
                    <button
                        type="button"
                        @click="toggle()"
                        class="ims-btn-secondary !px-2.5 !py-2"
                        :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
                        title="Toggle theme"
                    >
                        <svg x-show="!dark" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                        <svg x-show="dark" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            @if ($title)
                <h1 class="mb-6 text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">{{ $title }}</h1>
            @endif

            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white py-6 dark:border-navy-800 dark:bg-navy-900">
            <div class="mx-auto max-w-6xl px-4 text-center text-xs text-slate-500 dark:text-slate-400 sm:px-6 lg:px-8">
                &copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.
            </div>
        </footer>
    </div>

    @livewireScripts
</body>
</html>

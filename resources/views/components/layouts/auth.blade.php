@props([
    'title' => null,
    'heading' => null,
    'subheading' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title . ' · ' : '' }}{{ config('app.name') }}</title>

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
<body class="flex min-h-full items-center justify-center bg-slate-50 px-4 py-12 dark:bg-navy-950">
    <div class="w-full max-w-sm">
        <a href="{{ route('portal.home') }}" class="mb-6 flex flex-col items-center text-center">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-navy-700 text-base font-bold text-white">IM</span>
            <span class="mt-3 text-base font-semibold tracking-tight text-navy-900 dark:text-white">{{ config('app.name') }}</span>
        </a>

        @if ($heading)
            <div class="mb-5 text-center">
                <h1 class="text-lg font-semibold text-navy-900 dark:text-white">{{ $heading }}</h1>
                @if ($subheading)
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $subheading }}</p>
                @endif
            </div>
        @endif

        <div class="ims-card p-6">
            {{ $slot }}
        </div>
    </div>

    @livewireScripts
</body>
</html>

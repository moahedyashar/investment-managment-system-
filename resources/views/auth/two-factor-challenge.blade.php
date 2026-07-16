<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Two-factor authentication · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-50 px-4 py-12">
    <div class="w-full max-w-sm">
        <div class="mb-6 flex flex-col items-center text-center">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-navy-700 text-base font-bold text-white">IM</span>
            <h1 class="mt-4 text-lg font-semibold text-navy-900">Two-factor authentication</h1>
            <p class="mt-1 text-sm text-slate-500">
                Enter the 6-digit code from your authenticator app, or one of your recovery codes.
            </p>
        </div>

        <div class="ims-card p-6">
            @if ($errors->any())
                <div class="mb-4">
                    <x-error title="Verification failed">{{ $errors->first('code') }}</x-error>
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="code" class="ims-label">Authentication code</label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        autofocus
                        required
                        class="ims-input mt-1 text-center tracking-[0.4em]"
                        placeholder="000000"
                    >
                </div>

                <button type="submit" class="ims-btn-primary w-full">Verify</button>
            </form>
        </div>

        <form method="POST" action="{{ route('filament.admin.auth.logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-sm text-slate-500 underline-offset-2 hover:text-navy-700 hover:underline">
                Sign out
            </button>
        </form>
    </div>
</body>
</html>

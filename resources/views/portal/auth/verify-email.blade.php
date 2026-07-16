<x-layouts.auth title="Verify your email">
    <div class="text-center">
        <h1 class="text-lg font-semibold text-navy-900 dark:text-white">Verify your email</h1>
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
            Before continuing, please confirm your email address by clicking the link we just sent
            you. If you didn't receive it, request another below.
        </p>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="mt-6 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="ims-btn-primary">Resend verification email</button>
        </form>

        <form method="POST" action="{{ route('portal.logout') }}">
            @csrf
            <button type="submit" class="text-sm text-slate-500 hover:text-navy-700 dark:text-slate-400">Sign out</button>
        </form>
    </div>
</x-layouts.auth>

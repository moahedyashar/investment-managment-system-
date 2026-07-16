<x-layouts.portal title="Welcome, {{ auth()->user()->name }}">
    @if (session('status'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-6 sm:grid-cols-3">
        <x-card title="Your portfolio" subtitle="Coming soon">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                Live balances, holdings and returns will appear here once the portfolio module is
                delivered.
            </p>
        </x-card>

        <x-card title="Statements" subtitle="Coming soon">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                Downloadable account and investment statements will be available from your portal.
            </p>
        </x-card>

        <x-card title="Your account" subtitle="Profile">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500 dark:text-slate-400">Name</dt>
                    <dd class="font-medium text-navy-900 dark:text-white">{{ auth()->user()->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500 dark:text-slate-400">Email</dt>
                    <dd class="font-medium text-navy-900 dark:text-white">{{ auth()->user()->email }}</dd>
                </div>
            </dl>
        </x-card>
    </div>
</x-layouts.portal>

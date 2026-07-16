<x-layouts.portal>
    <x-slot:actions>
        <x-badge color="navy">Phase 0 · Foundation</x-badge>
    </x-slot:actions>

    <div class="space-y-8">
        <section class="ims-card px-6 py-10 sm:px-10">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-wide text-accent-600 dark:text-accent-400">Investor portal</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-navy-900 dark:text-white sm:text-4xl">
                    Your investments, clearly presented.
                </h1>
                <p class="mt-4 text-base leading-relaxed text-slate-600 dark:text-slate-300">
                    This is the branded client area of the Investment Management System. Secure
                    sign-in, live portfolio balances, statements and document downloads are
                    delivered in the phases that follow. The design system, layout and theming you
                    see here are the foundation everything else is built on.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    @auth
                        <x-button :href="route('portal.dashboard')">Go to your dashboard</x-button>
                    @else
                        <x-button :href="route('portal.login')">Sign in to your portal</x-button>
                    @endauth
                </div>
            </div>
        </section>

        <section class="grid gap-6 sm:grid-cols-3">
            <x-card title="Single source of truth" subtitle="Double-entry ledger">
                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Every balance you will see is derived from an immutable, balanced ledger — not a
                    mutable number in a column.
                </p>
            </x-card>

            <x-card title="Audited by default" subtitle="Full activity trail">
                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Sensitive actions are recorded to a tamper-evident audit log from the very first
                    release.
                </p>
            </x-card>

            <x-card title="Built for trust" subtitle="Security-first">
                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Private document storage, signed downloads and role-scoped access underpin the
                    whole platform.
                </p>
            </x-card>
        </section>
    </div>
</x-layouts.portal>

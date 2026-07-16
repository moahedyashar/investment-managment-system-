<div>
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Your portfolio</h1>
        <div class="flex items-center gap-3">
            @if ($client !== null)
                <x-button :href="route('portal.statement')" variant="secondary">Download statement</x-button>
            @endif
            <x-badge color="navy">{{ now()->format('M j, Y') }}</x-badge>
        </div>
    </div>

    @if ($client === null)
        <x-empty-state
            heading="No portfolio linked yet"
            description="Your account isn't linked to a client profile. Please contact your relationship manager."
            icon="document"
        />
    @else
        <div class="grid gap-6 sm:grid-cols-4">
            <x-card title="Net worth">
                <p class="text-2xl font-semibold text-navy-900 dark:text-white">{{ $netWorth->formatTo('en_US') }}</p>
            </x-card>
            <x-card title="Cash balance">
                <p class="text-2xl font-semibold text-navy-900 dark:text-white">{{ $walletTotal->formatTo('en_US') }}</p>
            </x-card>
            <x-card title="Invested">
                <p class="text-2xl font-semibold text-navy-900 dark:text-white">{{ $investedTotal->formatTo('en_US') }}</p>
            </x-card>
            <x-card title="Returns to date">
                <p class="text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $returnTotal->formatTo('en_US') }}</p>
            </x-card>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <x-card title="Allocation" class="lg:col-span-1">
                @if (count($allocationValues) > 0)
                    <div
                        x-data="{
                            chart: null,
                            init() {
                                this.chart = new window.ApexCharts(this.$refs.chart, {
                                    chart: { type: 'donut', height: 280, fontFamily: 'Inter, sans-serif' },
                                    series: @js($allocationValues),
                                    labels: @js($allocationLabels),
                                    legend: { position: 'bottom' },
                                    dataLabels: { enabled: false },
                                    colors: ['#2b3d57', '#4a6388', '#f59e0b', '#10b981', '#0ea5e9', '#f43f5e'],
                                });
                                this.chart.render();
                            }
                        }"
                    >
                        <div x-ref="chart"></div>
                    </div>
                @else
                    <p class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No active investments yet.</p>
                @endif
            </x-card>

            <x-card title="Active investments" class="lg:col-span-2" :padding="false">
                @if ($investments->isEmpty())
                    <div class="px-5 py-8">
                        <x-empty-state heading="No active investments" description="Your active positions will appear here." />
                    </div>
                @else
                    <x-table>
                        <x-slot:head>
                            <th class="px-5 py-3">Reference</th>
                            <th class="px-5 py-3">Product</th>
                            <th class="px-5 py-3 text-right">Invested</th>
                            <th class="px-5 py-3 text-right">Returns</th>
                        </x-slot:head>
                        @foreach ($investments as $investment)
                            <tr class="text-navy-900 dark:text-slate-100">
                                <td class="px-5 py-3 font-medium">{{ $investment->reference }}</td>
                                <td class="px-5 py-3">{{ $investment->product?->name }}</td>
                                <td class="px-5 py-3 text-right">{{ $investment->funded?->formatTo('en_US') }}</td>
                                <td class="px-5 py-3 text-right text-emerald-600 dark:text-emerald-400">
                                    {{ \Brick\Money\Money::ofMinor((int) $investment->realized_return_minor, $currency)->formatTo('en_US') }}
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>
    @endif
</div>

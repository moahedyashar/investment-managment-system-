<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        @can('transaction.approve')
            @livewire('approvals.pending-transactions')
        @endcan

        @can('investment.approve')
            @livewire('approvals.pending-investments')
        @endcan

        @can('profit_distribution.approve')
            @livewire('approvals.draft-distributions')
        @endcan

        @can('kyc.approve')
            @livewire('approvals.onboarding-review')
        @endcan

        @can('document.approve')
            @livewire('approvals.pending-documents')
        @endcan
    </div>
</x-filament-panels::page>

<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Analytics\Metrics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KeyMetricsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $metrics = app(Metrics::class);

        return [
            Stat::make('Assets under management', $metrics->aum()->formatTo('en_US'))
                ->description('Wallets + active investments')
                ->color('primary'),
            Stat::make('Net inflows', $metrics->netInflows()->formatTo('en_US'))
                ->description('Deposits − withdrawals')
                ->color('success'),
            Stat::make('Profits distributed', $metrics->profitsDistributed()->formatTo('en_US'))
                ->color('success'),
            Stat::make('Clients', (string) $metrics->totalClients()),
            Stat::make('Active investments', (string) $metrics->activeInvestments()),
            Stat::make('Pending approvals', (string) $metrics->pendingApprovals())
                ->color($metrics->pendingApprovals() > 0 ? 'warning' : 'gray'),
            Stat::make('Overdue KYC', (string) $metrics->overdueKyc())
                ->color($metrics->overdueKyc() > 0 ? 'danger' : 'gray'),
            Stat::make('Upcoming maturities (30d)', (string) $metrics->upcomingMaturities()),
        ];
    }
}

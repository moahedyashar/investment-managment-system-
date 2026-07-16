<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Analytics\Metrics;
use App\Models\PerformanceSnapshot;
use Illuminate\Database\Seeder;

/**
 * Backfills two weeks of daily snapshots (gently trending up to today's real
 * figures) so the dashboard trend chart has history out of the box.
 */
class SnapshotSeeder extends Seeder
{
    public function run(): void
    {
        $metrics = app(Metrics::class);
        $currency = $metrics->currency();

        $aum = $metrics->aum($currency)->getMinorAmount()->toInt();
        $deposits = $metrics->totalDeposits()->getMinorAmount()->toInt();
        $withdrawals = $metrics->totalWithdrawals()->getMinorAmount()->toInt();
        $fees = $metrics->feesCollected()->getMinorAmount()->toInt();
        $netProfit = $metrics->profitsDistributed()->getMinorAmount()->toInt();
        $clients = $metrics->totalClients();
        $active = $metrics->activeInvestments();

        for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
            $factor = 1 - ($daysAgo * 0.03);

            PerformanceSnapshot::query()->updateOrCreate(
                ['captured_on' => today()->subDays($daysAgo), 'currency' => $currency],
                [
                    'aum_minor' => (int) ($aum * $factor),
                    'clients_count' => $clients,
                    'active_investments' => $active,
                    'deposits_minor' => (int) ($deposits * $factor),
                    'withdrawals_minor' => $withdrawals,
                    'fees_minor' => $fees,
                    'net_profit_minor' => $netProfit,
                ],
            );
        }
    }
}

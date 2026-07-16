<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Analytics\Metrics;
use App\Models\PerformanceSnapshot;
use Illuminate\Console\Command;

/**
 * Records today's headline metrics. Idempotent per day (updateOrCreate), so it
 * can run on a schedule or be invoked manually to backfill "today".
 */
class CapturePerformanceSnapshot extends Command
{
    protected $signature = 'snapshots:capture';

    protected $description = 'Capture a daily performance snapshot for the dashboard trends.';

    public function handle(Metrics $metrics): int
    {
        $currency = $metrics->currency();

        PerformanceSnapshot::query()->updateOrCreate(
            ['captured_on' => today(), 'currency' => $currency],
            [
                'aum_minor' => $metrics->aum($currency)->getMinorAmount()->toInt(),
                'clients_count' => $metrics->totalClients(),
                'active_investments' => $metrics->activeInvestments(),
                'deposits_minor' => $metrics->totalDeposits($currency)->getMinorAmount()->toInt(),
                'withdrawals_minor' => $metrics->totalWithdrawals($currency)->getMinorAmount()->toInt(),
                'fees_minor' => $metrics->feesCollected($currency)->getMinorAmount()->toInt(),
                'net_profit_minor' => $metrics->profitsDistributed($currency)->getMinorAmount()->toInt(),
            ],
        );

        $this->info("Captured performance snapshot for {$currency} on ".today()->toDateString().'.');

        return self::SUCCESS;
    }
}

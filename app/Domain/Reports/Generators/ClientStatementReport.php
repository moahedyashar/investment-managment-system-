<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use App\Enums\TransactionType;
use App\Models\Client;
use App\Models\LedgerLine;

/**
 * A client's combined wallet movements over a period, with type breakdown.
 * Filters: client_id, from, until.
 */
final class ClientStatementReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $client = Client::query()->findOrFail($filters['client_id']);
        $from = $this->from($filters);
        $until = $this->until($filters);

        $accountIds = $client->accounts()->pluck('id')->all();
        $currency = (string) config('ims.base_currency');

        $lines = LedgerLine::query()
            ->with('transaction')
            ->whereIn('account_id', $accountIds)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('created_at', '<=', $until))
            ->orderBy('id')
            ->get();

        $byType = [];
        $rows = [];

        foreach ($lines as $line) {
            $type = $line->transaction?->type;
            $signed = $line->signedMinor();
            if ($type !== null) {
                $byType[$type->value] = ($byType[$type->value] ?? 0) + $signed;
            }

            $rows[] = [
                $line->created_at->format('Y-m-d'),
                $line->transaction?->reference,
                $type?->getLabel(),
                $this->money($signed, $currency),
            ];
        }

        $net = array_sum($byType);

        return new ReportDataset(
            title: 'Client statement',
            subtitle: $client->reference.' — '.$client->full_name,
            columns: ['Date', 'Reference', 'Type', 'Amount'],
            rows: $rows,
            totals: [
                'Deposits' => $this->money($byType[TransactionType::Deposit->value] ?? 0, $currency),
                'Withdrawals' => $this->money($byType[TransactionType::Withdrawal->value] ?? 0, $currency),
                'Fees' => $this->money($byType[TransactionType::Fee->value] ?? 0, $currency),
                'Profit' => $this->money($byType[TransactionType::Profit->value] ?? 0, $currency),
                'Net movement' => $this->money((int) $net, $currency),
            ],
            filters: ['Client' => $client->reference],
            period: $this->periodLabel($filters),
        );
    }
}

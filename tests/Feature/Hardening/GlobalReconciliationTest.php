<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

it('keeps the entire ledger balanced to zero per currency across a full seeded dataset', function () {
    $this->seed(DatabaseSeeder::class);

    $imbalances = DB::table('ledger_lines')
        ->selectRaw("currency, SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE -amount_minor END) AS net")
        ->groupBy('currency')
        ->get();

    expect(DB::table('ledger_lines')->count())->toBeGreaterThan(0);

    foreach ($imbalances as $row) {
        expect((int) $row->net)->toBe(0, "Ledger is unbalanced in {$row->currency}");
    }
});

it('keeps every individual transaction balanced per currency', function () {
    $this->seed(DatabaseSeeder::class);

    $unbalanced = DB::table('ledger_lines')
        ->selectRaw('transaction_id, currency, SUM(CASE WHEN direction = \'credit\' THEN amount_minor ELSE -amount_minor END) AS net')
        ->groupBy('transaction_id', 'currency')
        ->havingRaw('SUM(CASE WHEN direction = \'credit\' THEN amount_minor ELSE -amount_minor END) <> 0')
        ->count();

    expect($unbalanced)->toBe(0);
});

it('matches every account snapshot to the sum of its ledger lines', function () {
    $this->seed(DatabaseSeeder::class);

    $mismatches = DB::table('balance_snapshots as s')
        ->leftJoin('ledger_lines as l', 'l.account_id', '=', 's.account_id')
        ->groupBy('s.account_id', 's.balance_minor')
        ->selectRaw('s.account_id, s.balance_minor - COALESCE(SUM(CASE WHEN l.direction = \'credit\' THEN l.amount_minor ELSE -l.amount_minor END), 0) AS diff')
        ->havingRaw('s.balance_minor - COALESCE(SUM(CASE WHEN l.direction = \'credit\' THEN l.amount_minor ELSE -l.amount_minor END), 0) <> 0')
        ->count();

    expect($mismatches)->toBe(0);
});

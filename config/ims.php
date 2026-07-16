<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Base currency
    |--------------------------------------------------------------------------
    | The system's reporting currency and the default for new accounts. Phase 11
    | exposes this (and the threshold below) through the settings UI.
    */
    'base_currency' => env('BASE_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Large-transaction alert threshold (minor units)
    |--------------------------------------------------------------------------
    | Transactions at or above this amount are flagged for alerting (Phase 10).
    */
    'large_transaction_threshold_minor' => (int) env('LARGE_TRANSACTION_THRESHOLD_MINOR', 1_000_000),

    /*
    |--------------------------------------------------------------------------
    | Low-balance alert threshold (minor units)
    |--------------------------------------------------------------------------
    | A client wallet at or below this balance after a debit raises a low-balance
    | alert (Phase 10).
    */
    'low_balance_threshold_minor' => (int) env('LOW_BALANCE_THRESHOLD_MINOR', 10_000),
];

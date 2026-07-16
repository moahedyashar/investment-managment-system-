<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Transaction;

final class LargeTransactionAlert extends PreferenceAwareNotification
{
    public function __construct(public readonly Transaction $transaction) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::LargeTransaction;
    }

    protected function title(): string
    {
        return 'Large transaction settled';
    }

    protected function body(): string
    {
        $amount = $this->transaction->amount?->formatTo('en_US') ?? '';

        return "{$this->transaction->reference} ({$this->transaction->type?->getLabel()}) for {$amount} has settled.";
    }
}

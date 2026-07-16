<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Transaction;

final class TransactionPendingApproval extends PreferenceAwareNotification
{
    public function __construct(public readonly Transaction $transaction) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::PendingApproval;
    }

    protected function title(): string
    {
        return 'Transaction awaiting approval';
    }

    protected function body(): string
    {
        $amount = $this->transaction->amount?->formatTo('en_US') ?? '';

        return "{$this->transaction->reference} ({$this->transaction->type?->getLabel()}) for {$amount} needs review.";
    }
}

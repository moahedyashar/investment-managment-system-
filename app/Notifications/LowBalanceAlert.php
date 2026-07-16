<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Account;

final class LowBalanceAlert extends PreferenceAwareNotification
{
    public function __construct(public readonly Account $account) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::LowBalance;
    }

    protected function title(): string
    {
        return 'Low account balance';
    }

    protected function body(): string
    {
        return "Account {$this->account->reference} balance is {$this->account->balance()->formatTo('en_US')}.";
    }
}

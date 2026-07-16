<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Investment;

final class InvestmentMaturedNotification extends PreferenceAwareNotification
{
    public function __construct(public readonly Investment $investment) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::MaturedInvestment;
    }

    protected function title(): string
    {
        return 'Investment matured';
    }

    protected function body(): string
    {
        return "Investment {$this->investment->reference} has matured.";
    }
}

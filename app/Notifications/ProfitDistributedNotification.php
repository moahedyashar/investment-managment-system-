<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;
use Brick\Money\Money;

final class ProfitDistributedNotification extends PreferenceAwareNotification
{
    public function __construct(
        public readonly string $reference,
        public readonly Money $netShare,
    ) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::ProfitDistribution;
    }

    protected function title(): string
    {
        return 'Profit distributed';
    }

    protected function body(): string
    {
        return "A profit share of {$this->netShare->formatTo('en_US')} has been credited ({$this->reference}).";
    }
}

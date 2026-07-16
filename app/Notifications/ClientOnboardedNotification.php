<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Client;

final class ClientOnboardedNotification extends PreferenceAwareNotification
{
    public function __construct(public readonly Client $client) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::ClientOnboarding;
    }

    protected function title(): string
    {
        return 'New client onboarded';
    }

    protected function body(): string
    {
        return "{$this->client->full_name} ({$this->client->reference}) has completed onboarding.";
    }
}

<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationCategory;

final class DocumentsExpiringDigest extends PreferenceAwareNotification
{
    public function __construct(public readonly int $count) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::ExpiringDocuments;
    }

    protected function title(): string
    {
        return 'Documents expiring soon';
    }

    protected function body(): string
    {
        return "{$this->count} verified document(s) will expire within 30 days.";
    }

    protected function url(): ?string
    {
        return url('/admin/documents');
    }
}

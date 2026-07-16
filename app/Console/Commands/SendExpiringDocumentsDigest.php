<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Document;
use App\Notifications\DocumentsExpiringDigest;
use App\Support\Notifications\Recipients;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Daily digest: if any verified documents are expiring within 30 days, alert
 * the admins. Delivery respects each recipient's notification preferences.
 */
class SendExpiringDocumentsDigest extends Command
{
    protected $signature = 'notifications:expiring-documents';

    protected $description = 'Notify admins of documents nearing expiry.';

    public function handle(Recipients $recipients): int
    {
        $count = Document::query()->expiringSoon()->count();

        if ($count > 0) {
            Notification::send($recipients->admins(), new DocumentsExpiringDigest($count));
        }

        $this->info("Expiring-documents digest: {$count} document(s).");

        return self::SUCCESS;
    }
}

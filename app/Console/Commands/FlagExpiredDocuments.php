<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\DocumentStatus;
use App\Models\Document;
use Illuminate\Console\Command;

/**
 * Transitions verified documents that have passed their expiry date to the
 * "expired" status. Scheduled daily. Notifications for documents *nearing*
 * expiry are delivered in Phase 10; this command only produces the flag, and
 * the "expiring soon" view is driven by Document::scopeExpiringSoon().
 */
class FlagExpiredDocuments extends Command
{
    protected $signature = 'documents:flag-expired';

    protected $description = 'Mark verified documents past their expiry date as expired.';

    public function handle(): int
    {
        $count = Document::query()
            ->pastExpiry()
            ->update(['status' => DocumentStatus::Expired->value]);

        $this->info("Flagged {$count} expired document(s).");

        return self::SUCCESS;
    }
}

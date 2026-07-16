<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Distributions\Events\ProfitDistributed;
use App\Notifications\ProfitDistributedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyProfitDistributed implements ShouldQueue
{
    public function handle(ProfitDistributed $event): void
    {
        $event->distribution->loadMissing('allocations.client.portalUser');

        foreach ($event->distribution->allocations as $allocation) {
            $portalUser = $allocation->client?->portalUser;

            if ($portalUser !== null) {
                Notification::send(
                    $portalUser,
                    new ProfitDistributedNotification($event->distribution->reference, $allocation->net_share),
                );
            }
        }
    }
}

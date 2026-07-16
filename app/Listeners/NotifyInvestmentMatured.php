<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Investments\Events\InvestmentMatured;
use App\Notifications\InvestmentMaturedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyInvestmentMatured implements ShouldQueue
{
    public function handle(InvestmentMatured $event): void
    {
        $portalUser = $event->investment->client?->portalUser;

        if ($portalUser !== null) {
            Notification::send($portalUser, new InvestmentMaturedNotification($event->investment));
        }
    }
}

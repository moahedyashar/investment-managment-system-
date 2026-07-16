<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Compliance\Events\ClientOnboarded;
use App\Notifications\ClientOnboardedNotification;
use App\Support\Notifications\Recipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyClientOnboarded implements ShouldQueue
{
    public function __construct(private readonly Recipients $recipients) {}

    public function handle(ClientOnboarded $event): void
    {
        Notification::send(
            $this->recipients->admins(),
            new ClientOnboardedNotification($event->client),
        );
    }
}

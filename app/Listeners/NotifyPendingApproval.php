<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Transactions\Events\TransactionRequested;
use App\Notifications\TransactionPendingApproval;
use App\Support\Notifications\Recipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyPendingApproval implements ShouldQueue
{
    public function __construct(private readonly Recipients $recipients) {}

    public function handle(TransactionRequested $event): void
    {
        Notification::send(
            $this->recipients->transactionApprovers(),
            new TransactionPendingApproval($event->transaction),
        );
    }
}

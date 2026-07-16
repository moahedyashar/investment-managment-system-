<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\AccountPurpose;
use App\Notifications\LargeTransactionAlert;
use App\Notifications\LowBalanceAlert;
use App\Support\Notifications\Recipients;
use App\Support\Settings\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * On a settled money movement, alerts approvers when it is large, and admins
 * when the client wallet falls to/below the low-balance threshold. Handles
 * FundsDeposited / FundsWithdrawn / FundsTransferred.
 */
class AlertOnLargeTransaction implements ShouldQueue
{
    public function __construct(
        private readonly Recipients $recipients,
        private readonly Settings $settings,
    ) {}

    public function handle(object $event): void
    {
        $transaction = $event->transaction;

        if ((int) $transaction->amount_minor >= $this->settings->largeTransactionThresholdMinor()) {
            Notification::send(
                $this->recipients->transactionApprovers(),
                new LargeTransactionAlert($transaction),
            );
        }

        $account = $transaction->account;

        if ($account !== null
            && $account->purpose === AccountPurpose::ClientWallet
            && $account->balance()->getMinorAmount()->toInt() <= $this->settings->lowBalanceThresholdMinor()) {
            Notification::send($this->recipients->admins(), new LowBalanceAlert($account));
        }
    }
}

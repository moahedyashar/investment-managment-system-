<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Transactions\RecordTransactionRequest;
use App\Enums\NotificationCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\LargeTransactionAlert;
use App\Notifications\TransactionPendingApproval;
use App\Support\Authorization\RoleName;
use Brick\Money\Money;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    Notification::fake();
});

it('alerts approvers of a large transaction on mail and in-app by default', function () {
    $approver = userWithRole(RoleName::PortfolioManager);
    $account = Account::factory()->create();

    DepositFunds::run($account, Money::of(20_000, 'USD'), (string) Str::uuid());

    Notification::assertSentTo(
        $approver,
        LargeTransactionAlert::class,
        fn ($notification, array $channels): bool => in_array('mail', $channels, true) && in_array('database', $channels, true),
    );
});

it('does not alert on a transaction below the large threshold', function () {
    $approver = userWithRole(RoleName::PortfolioManager);
    $account = Account::factory()->create();

    DepositFunds::run($account, Money::of(50, 'USD'), (string) Str::uuid());

    Notification::assertNotSentTo($approver, LargeTransactionAlert::class);
});

it('suppresses a category the user has fully disabled', function () {
    $approver = userWithRole(RoleName::PortfolioManager);
    NotificationPreference::create([
        'user_id' => $approver->id,
        'category' => NotificationCategory::LargeTransaction->value,
        'mail' => false,
        'database' => false,
    ]);
    $account = Account::factory()->create();

    DepositFunds::run($account, Money::of(20_000, 'USD'), (string) Str::uuid());

    // The notification resolves to NO channels for this user, so Laravel never
    // dispatches it (an empty via() is skipped) — nothing is delivered.
    Notification::assertNotSentTo($approver, LargeTransactionAlert::class);
});

it('notifies approvers when a transaction is requested for approval', function () {
    $approver = userWithRole(RoleName::PortfolioManager);
    $maker = User::factory()->create();
    $account = Account::factory()->create();

    RecordTransactionRequest::run(
        type: TransactionType::Deposit,
        account: $account,
        amount: Money::of(100, 'USD'),
        initiatedBy: $maker->id,
    );

    Notification::assertSentTo($approver, TransactionPendingApproval::class);
});

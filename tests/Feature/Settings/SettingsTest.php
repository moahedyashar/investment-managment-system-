<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Models\Account;
use App\Notifications\LargeTransactionAlert;
use App\Support\Authorization\RoleName;
use App\Support\Settings\Settings;
use Brick\Money\Money;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

it('falls back to config and then persists a typed setting', function () {
    $settings = app(Settings::class);

    expect($settings->largeTransactionThresholdMinor())
        ->toBe((int) config('ims.large_transaction_threshold_minor'));

    $settings->set('large_transaction_threshold_minor', 500);

    expect(app(Settings::class)->largeTransactionThresholdMinor())->toBe(500);
});

it('drives the large-transaction alert from the settings threshold', function () {
    Notification::fake();
    $approver = userWithRole(RoleName::PortfolioManager);

    // Lower the threshold to $10 — a $50 deposit now qualifies as "large".
    app(Settings::class)->set('large_transaction_threshold_minor', 1_000);

    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(50, 'USD'), (string) Str::uuid());

    Notification::assertSentTo($approver, LargeTransactionAlert::class);
});

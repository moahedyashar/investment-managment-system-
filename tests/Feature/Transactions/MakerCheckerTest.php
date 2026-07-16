<?php

declare(strict_types=1);

use App\Domain\Ledger\Exceptions\InsufficientFunds;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\ApproveTransaction;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Domain\Transactions\MarkReconciled;
use App\Domain\Transactions\RecordTransactionRequest;
use App\Domain\Transactions\RejectTransaction;
use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\User;
use Brick\Money\Money;

it('runs a full maker → checker → settled deposit', function () {
    $maker = User::factory()->create();
    $checker = User::factory()->create();
    $account = Account::factory()->create();

    $pending = RecordTransactionRequest::run(TransactionType::Deposit, $account, Money::of(100, 'USD'), $maker->id);

    expect($pending->status)->toBe(TransactionStatus::Pending)
        ->and($pending->lines()->count())->toBe(0)
        ->and($account->balance()->getMinorAmount()->toInt())->toBe(0);

    $settled = ApproveTransaction::run($pending, $checker);

    expect($settled->status)->toBe(TransactionStatus::Settled)
        ->and($settled->approved_by)->toBe($checker->id)
        ->and($settled->lines()->count())->toBe(2)
        ->and($account->balance()->getMinorAmount()->toInt())->toBe(10_000);
});

it('forbids the initiator from approving their own transaction', function () {
    $maker = User::factory()->create();
    $account = Account::factory()->create();

    $pending = RecordTransactionRequest::run(TransactionType::Deposit, $account, Money::of(50, 'USD'), $maker->id);

    ApproveTransaction::run($pending, $maker);
})->throws(SelfApprovalNotAllowed::class);

it('moves no money when a transaction is rejected', function () {
    $maker = User::factory()->create();
    $checker = User::factory()->create();
    $account = Account::factory()->create();

    $pending = RecordTransactionRequest::run(TransactionType::Deposit, $account, Money::of(100, 'USD'), $maker->id);
    $rejected = RejectTransaction::run($pending, $checker, 'Suspicious activity');

    expect($rejected->status)->toBe(TransactionStatus::Rejected)
        ->and($rejected->rejection_reason)->toBe('Suspicious activity')
        ->and($rejected->lines()->count())->toBe(0)
        ->and($account->balance()->getMinorAmount()->toInt())->toBe(0);
});

it('cannot approve a transaction that is no longer pending', function () {
    $maker = User::factory()->create();
    $checker = User::factory()->create();
    $account = Account::factory()->create();

    $pending = RecordTransactionRequest::run(TransactionType::Deposit, $account, Money::of(100, 'USD'), $maker->id);
    ApproveTransaction::run($pending, $checker);

    ApproveTransaction::run($pending->fresh(), $checker);
})->throws(InvalidStateTransition::class);

it('surfaces insufficient funds when approving an overdrawing withdrawal', function () {
    $maker = User::factory()->create();
    $checker = User::factory()->create();
    $account = Account::factory()->create(); // empty

    $pending = RecordTransactionRequest::run(TransactionType::Withdrawal, $account, Money::of(100, 'USD'), $maker->id);

    ApproveTransaction::run($pending, $checker);
})->throws(InsufficientFunds::class);

it('marks a settled transaction reconciled', function () {
    $maker = User::factory()->create();
    $checker = User::factory()->create();
    $account = Account::factory()->create();

    $pending = RecordTransactionRequest::run(TransactionType::Deposit, $account, Money::of(100, 'USD'), $maker->id);
    $settled = ApproveTransaction::run($pending, $checker);

    $reconciled = MarkReconciled::run($settled, $checker);

    expect($reconciled->reconciliation_status)->toBe(ReconciliationStatus::Reconciled)
        ->and($reconciled->reconciled_by)->toBe($checker->id);
});

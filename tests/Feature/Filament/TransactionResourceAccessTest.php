<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\Transaction;
use App\Support\Authorization\RoleName;

it('renders the transactions and accounts screens for an admin', function () {
    $admin = userWithRole(RoleName::Admin);
    Account::factory()->count(2)->create();

    $this->actingAs($admin);
    $this->get('/admin/transactions')->assertSuccessful();
    $this->get('/admin/accounts')->assertSuccessful();
});

it('grants the accountant create (maker) but not approve (checker)', function () {
    $accountant = userWithRole(RoleName::Accountant);

    expect($accountant->can('create', Transaction::class))->toBeTrue()
        ->and($accountant->can('approve', Transaction::factory()->create()))->toBeFalse();
});

it('grants the portfolio manager approve (checker)', function () {
    $pm = userWithRole(RoleName::PortfolioManager);

    expect($pm->can('approve', Transaction::factory()->create()))->toBeTrue();
});

it('lets the auditor view transactions but not create them', function () {
    $auditor = userWithRole(RoleName::Auditor);

    $this->actingAs($auditor);
    $this->get('/admin/transactions')->assertSuccessful();

    expect($auditor->can('create', Transaction::class))->toBeFalse();
});

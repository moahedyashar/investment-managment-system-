<?php

declare(strict_types=1);

use App\Models\Investment;
use App\Support\Authorization\RoleName;

it('renders the investment screens for an admin', function () {
    $admin = userWithRole(RoleName::Admin);
    Investment::factory()->count(2)->create();

    $this->actingAs($admin);
    $this->get('/admin/investment-products')->assertSuccessful();
    $this->get('/admin/investments')->assertSuccessful();
});

it('grants the portfolio manager investment approve, denies the accountant', function () {
    $pm = userWithRole(RoleName::PortfolioManager);
    $accountant = userWithRole(RoleName::Accountant);
    $investment = Investment::factory()->create();

    expect($pm->can('approve', $investment))->toBeTrue()
        ->and($accountant->can('approve', $investment))->toBeFalse();
});

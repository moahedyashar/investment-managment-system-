<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Livewire\Portal\Portfolio;
use App\Models\Account;
use App\Models\Client;
use App\Models\User;
use Brick\Money\Money;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('shows a linked client their own balance', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['portal_user_id' => $user->id]);

    $wallet = Account::factory()->create([
        'owner_type' => $client->getMorphClass(),
        'owner_id' => $client->id,
        'currency' => 'USD',
    ]);
    DepositFunds::run($wallet, Money::of(1_000, 'USD'), (string) Str::uuid());

    Livewire::actingAs($user)
        ->test(Portfolio::class)
        ->assertSee('Your portfolio')
        ->assertSee('$1,000.00');
});

it('shows an empty state when the user is not linked to a client', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Portfolio::class)
        ->assertSee('No portfolio linked yet');
});

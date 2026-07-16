<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\OpenAccount;
use App\Models\Client;
use App\Models\User;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('lets a linked client download their own statement', function () {
    $user = User::factory()->create();
    $client = Client::factory()->create(['portal_user_id' => $user->id]);
    $wallet = OpenAccount::run($client, 'USD');
    DepositFunds::run($wallet, Money::of(500, 'USD'), (string) Str::uuid());

    $response = $this->actingAs($user)->get(route('portal.statement'));

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

it('404s when the user is not linked to a client', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('portal.statement'))->assertNotFound();
});

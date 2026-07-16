<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\OpenAccount;
use App\Domain\Ledger\Actions\WithdrawFunds;
use App\Models\Client;
use Brick\Money\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Gives every client a base-currency wallet with some opening history, so the
 * portfolio/dashboard phases have realistic balances to work with.
 */
class LedgerSeeder extends Seeder
{
    public function run(): void
    {
        $currency = (string) config('ims.base_currency');

        Client::query()->get()->each(function (Client $client) use ($currency): void {
            $account = OpenAccount::run($client, $currency);

            DepositFunds::run(
                $account,
                Money::of(random_int(5, 50) * 1000, $currency),
                (string) Str::uuid(),
                description: 'Opening deposit',
            );

            if (random_int(0, 1) === 1) {
                WithdrawFunds::run(
                    $account,
                    Money::of(random_int(1, 4) * 1000, $currency),
                    (string) Str::uuid(),
                    description: 'Withdrawal',
                );
            }
        });
    }
}

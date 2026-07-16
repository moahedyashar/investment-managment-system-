<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Investments\ActivateInvestment;
use App\Domain\Investments\FundInvestment;
use App\Domain\Investments\RegisterInvestment;
use App\Domain\Investments\SubmitInvestmentForApproval;
use App\Enums\AccountPurpose;
use App\Enums\FeeBasis;
use App\Enums\FeeType;
use App\Models\Account;
use App\Models\Client;
use App\Models\FeeRule;
use App\Models\InvestmentProduct;
use App\Models\ProfitDistribution;
use App\Models\User;
use Brick\Money\Money;
use Illuminate\Database\Seeder;

class InvestmentSeeder extends Seeder
{
    public function run(): void
    {
        $currency = (string) config('ims.base_currency');
        $approver = User::query()->where('email', 'superadmin@example.com')->first();

        $products = InvestmentProduct::factory()->count(4)->open()->create(['currency' => $currency]);

        // A management fee rule on each product.
        $products->each(fn (InvestmentProduct $product) => FeeRule::factory()->create([
            'investment_product_id' => $product->id,
            'name' => 'Annual management fee',
            'fee_type' => FeeType::Management->value,
            'basis' => FeeBasis::Principal->value,
            'rate_bps' => 150,
            'currency' => $currency,
        ]));

        // Deterministic order: the portal-linked client is #1, and PartySeeder
        // UPDATEs it — without an explicit order a LIMIT in Postgres returns heap
        // order, which can push the updated portal client out of the first 6 and
        // leave it with no investment. orderBy('id') keeps it in the set.
        Client::query()->orderBy('id')->take(6)->get()->each(function (Client $client) use ($products, $currency, $approver): void {
            $wallet = Account::query()
                ->where('owner_type', $client->getMorphClass())
                ->where('owner_id', $client->getKey())
                ->where('purpose', AccountPurpose::ClientWallet->value)
                ->where('currency', $currency)
                ->first();

            // Only invest where the wallet can comfortably fund $1,000.
            if ($wallet === null || $wallet->balance()->getMinorAmount()->toInt() < 150_000) {
                return;
            }

            $amount = Money::of(1000, $currency);
            $investment = RegisterInvestment::run($products->random(), $client, $amount, $wallet, null);
            SubmitInvestmentForApproval::run($investment);
            FundInvestment::run($investment, $amount, null);

            if ($approver !== null) {
                ActivateInvestment::run($investment->refresh(), $approver);
            }
        });

        // A draft profit distribution for the product with the most active money,
        // ready to be distributed from the UI.
        $product = $products
            ->sortByDesc(fn (InvestmentProduct $p): int => (int) $p->investments()->where('status', 'active')->sum('funded_minor'))
            ->first();

        if ($product !== null && $product->investments()->where('status', 'active')->exists()) {
            ProfitDistribution::factory()->create([
                'investment_product_id' => $product->id,
                'currency' => $currency,
                'gross_profit_minor' => 50_000, // $500 pool
                'performance_fee_bps' => 1_000,
                'tax_withholding_bps' => 500,
            ]);
        }
    }
}

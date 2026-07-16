<?php

declare(strict_types=1);

namespace App\Livewire\Portal;

use App\Enums\InvestmentStatus;
use App\Models\Client;
use Brick\Money\Money;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.portal')]
class Portfolio extends Component
{
    public function render(): View
    {
        $currency = (string) config('ims.base_currency');
        $client = Client::query()
            ->where('portal_user_id', auth()->id())
            ->with(['accounts.snapshot', 'investments.product'])
            ->first();

        $walletTotal = Money::ofMinor(0, $currency);
        $investedTotal = Money::ofMinor(0, $currency);
        $returnTotal = Money::ofMinor(0, $currency);
        $allocation = [];

        if ($client !== null) {
            foreach ($client->accounts as $account) {
                if ($account->currency === $currency && $account->snapshot) {
                    $walletTotal = $walletTotal->plus($account->snapshot->balance);
                }
            }

            foreach ($client->investments->where('status', InvestmentStatus::Active) as $investment) {
                if ($investment->currency !== $currency) {
                    continue;
                }
                $investedTotal = $investedTotal->plus(Money::ofMinor((int) $investment->funded_minor, $currency));
                $returnTotal = $returnTotal->plus(Money::ofMinor((int) $investment->realized_return_minor, $currency));

                $name = $investment->product?->name ?? 'Investment';
                $allocation[$name] = ($allocation[$name] ?? 0) + (int) $investment->funded_minor;
            }
        }

        return view('livewire.portal.portfolio', [
            'client' => $client,
            'currency' => $currency,
            'walletTotal' => $walletTotal,
            'investedTotal' => $investedTotal,
            'returnTotal' => $returnTotal,
            'netWorth' => $walletTotal->plus($investedTotal),
            'investments' => $client?->investments->where('status', InvestmentStatus::Active) ?? collect(),
            'allocationLabels' => array_keys($allocation),
            'allocationValues' => array_values(array_map(fn (int $minor): float => $minor / 100, $allocation)),
        ]);
    }
}

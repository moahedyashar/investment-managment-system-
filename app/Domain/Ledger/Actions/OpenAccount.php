<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Actions;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\AccountPurpose;
use App\Enums\AccountStatus;
use App\Models\Account;
use Illuminate\Database\Eloquent\Model;

/**
 * Opens a single-currency account for an owner (typically a client wallet). The
 * balance snapshot is created automatically by the Account model.
 */
final class OpenAccount implements Action
{
    use AsAction;

    public function handle(
        Model $owner,
        ?string $currency = null,
        AccountPurpose $purpose = AccountPurpose::ClientWallet,
        ?string $name = null,
        bool $allowNegative = false,
    ): Account {
        $currency ??= (string) config('ims.base_currency');

        $account = new Account([
            'purpose' => $purpose->value,
            'name' => $name ?? (($owner->getAttribute('full_name') ?? 'Account').' wallet'),
            'currency' => $currency,
            'allow_negative' => $allowNegative,
            'status' => AccountStatus::Active->value,
        ]);

        $account->owner()->associate($owner);
        $account->save();

        return $account;
    }
}

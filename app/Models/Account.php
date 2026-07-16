<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountPurpose;
use App\Enums\AccountStatus;
use App\Enums\LedgerDirection;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A single-currency account. Client wallets are owned by a party; system
 * accounts (clearing, fee income, holding, suspense) have no owner and provide
 * the contra side of double-entry postings.
 */
class Account extends Model implements Auditable
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    use RecordsActivity;

    protected $fillable = [
        'reference',
        'purpose',
        'name',
        'currency',
        'allow_negative',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'purpose' => AccountPurpose::class,
            'status' => AccountStatus::class,
            'allow_negative' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Account $account): void {
            if (blank($account->reference)) {
                $next = (int) (static::max('id') ?? 0) + 1;
                $account->reference = sprintf('ACC-%06d', $next);
            }
        });

        static::created(function (Account $account): void {
            $account->snapshot()->create([
                'balance_minor' => 0,
                'currency' => $account->currency,
            ]);
        });
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasOne<BalanceSnapshot, $this>
     */
    public function snapshot(): HasOne
    {
        return $this->hasOne(BalanceSnapshot::class);
    }

    /**
     * @return HasMany<LedgerLine, $this>
     */
    public function ledgerLines(): HasMany
    {
        return $this->hasMany(LedgerLine::class);
    }

    /**
     * The cached running balance (from the snapshot).
     */
    public function balance(): Money
    {
        $snapshot = $this->snapshot()->first();

        return $snapshot?->balance ?? Money::ofMinor(0, $this->currency);
    }

    /**
     * The authoritative balance recomputed from ledger lines — used for
     * reconciliation/verification, not hot reads.
     */
    public function balanceFromLines(): Money
    {
        $minor = (int) $this->ledgerLines()
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE -amount_minor END), 0) AS net")
            ->value('net');

        return Money::ofMinor($minor, $this->currency);
    }

    public function isSystem(): bool
    {
        return $this->purpose->isSystem();
    }

    /**
     * The balance converted to the base/reporting currency using the latest FX
     * rate, or null if no rate is available. Returns the balance unchanged when
     * the account is already in the base currency.
     */
    public function balanceInBase(): ?Money
    {
        $base = (string) config('ims.base_currency');

        if ($this->currency === $base) {
            return $this->balance();
        }

        $rate = ExchangeRate::latestRate($this->currency, $base);

        if ($rate === null) {
            return null;
        }

        return $this->balance()->convertedTo($base, $rate, null, RoundingMode::HALF_UP);
    }

    public static function directionSign(LedgerDirection $direction): int
    {
        return $direction->balanceSign();
    }
}

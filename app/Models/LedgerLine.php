<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\LedgerDirection;
use App\Models\Concerns\Immutable;
use Database\Factories\LedgerLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single immutable double-entry posting. Created only by the Ledger service;
 * never updated or deleted (enforced both here via {@see Immutable} and by a
 * database trigger). amount is always positive — sign lives in `direction`.
 */
class LedgerLine extends Model
{
    /** @use HasFactory<LedgerLineFactory> */
    use HasFactory;

    use Immutable;

    public const UPDATED_AT = null;

    protected $fillable = [
        'transaction_id',
        'account_id',
        'direction',
        'amount_minor',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'direction' => LedgerDirection::class,
            'amount_minor' => 'integer',
            'amount' => MoneyCast::class.':amount_minor,currency',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Signed minor amount: positive for credits, negative for debits.
     */
    public function signedMinor(): int
    {
        return $this->direction->balanceSign() * (int) $this->amount_minor;
    }
}

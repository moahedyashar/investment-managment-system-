<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\BalanceSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The fast, lockable running balance for an account. Read FOR UPDATE before any
 * money-moving write; the ledger lines remain the source of truth.
 */
class BalanceSnapshot extends Model
{
    /** @use HasFactory<BalanceSnapshotFactory> */
    use HasFactory;

    protected $fillable = [
        'account_id',
        'balance_minor',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'balance_minor' => 'integer',
            'balance' => MoneyCast::class.':balance_minor,currency',
        ];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}

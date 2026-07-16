<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Journal header. Its balanced {@see LedgerLine}s are the truth; the
 * amount/currency here are a denormalised headline figure for display.
 */
class Transaction extends Model implements Auditable
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    use RecordsActivity;

    protected $fillable = [
        'reference',
        'type',
        'status',
        'amount_minor',
        'currency',
        'account_id',
        'counter_account_id',
        'idempotency_key',
        'initiated_by',
        'approved_by',
        'approved_at',
        'posted_at',
        'reverses_transaction_id',
        'description',
        'payment_method',
        'bank_reference',
        'reconciliation_status',
        'reconciled_at',
        'reconciled_by',
        'rejection_reason',
        'rejected_by',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'reconciliation_status' => ReconciliationStatus::class,
            'amount_minor' => 'integer',
            'amount' => MoneyCast::class.':amount_minor,currency',
            'approved_at' => 'datetime',
            'posted_at' => 'datetime',
            'reconciled_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'counter_account_id');
    }

    /**
     * @return HasMany<LedgerLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(LedgerLine::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'reverses_transaction_id');
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function reversals(): HasMany
    {
        return $this->hasMany(Transaction::class, 'reverses_transaction_id');
    }

    public function isReversed(): bool
    {
        return $this->reversals()->exists();
    }
}

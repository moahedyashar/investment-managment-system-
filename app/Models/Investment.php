<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\InvestmentStatus;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Brick\Money\Money;
use Database\Factories\InvestmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Investment extends Model implements Auditable
{
    /** @use HasFactory<InvestmentFactory> */
    use HasFactory;

    use RecordsActivity;
    use SoftDeletes;

    protected $fillable = [
        'reference',
        'investment_product_id',
        'client_id',
        'account_id',
        'holding_account_id',
        'currency',
        'amount_minor',
        'funded_minor',
        'expected_return_minor',
        'realized_return_minor',
        'unrealized_return_minor',
        'status',
        'start_date',
        'maturity_date',
        'created_by',
        'approved_by',
        'approved_at',
        'exit_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvestmentStatus::class,
            'amount' => MoneyCast::class.':amount_minor,currency',
            'funded' => MoneyCast::class.':funded_minor,currency',
            'expected_return' => MoneyCast::class.':expected_return_minor,currency',
            'realized_return' => MoneyCast::class.':realized_return_minor,currency',
            'unrealized_return' => MoneyCast::class.':unrealized_return_minor,currency',
            'amount_minor' => 'integer',
            'funded_minor' => 'integer',
            'start_date' => 'date',
            'maturity_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Investment $investment): void {
            if (blank($investment->reference)) {
                $next = (int) (static::withTrashed()->max('id') ?? 0) + 1;
                $investment->reference = sprintf('INV-%05d', $next);
            }
        });
    }

    /**
     * @return BelongsTo<InvestmentProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(InvestmentProduct::class, 'investment_product_id');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function holdingAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'holding_account_id');
    }

    /**
     * @return HasMany<InvestmentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(InvestmentAllocation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    /**
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable')->latest();
    }

    public function isFullyFunded(): bool
    {
        return (int) $this->funded_minor >= (int) $this->amount_minor;
    }

    public function remainingToFund(): Money
    {
        $remaining = max(0, (int) $this->amount_minor - (int) $this->funded_minor);

        return Money::ofMinor($remaining, $this->currency);
    }
}

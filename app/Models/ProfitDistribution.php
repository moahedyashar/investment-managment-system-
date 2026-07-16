<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\DistributionStatus;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Database\Factories\ProfitDistributionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A pool of profit declared for a product, split across its active investments.
 */
class ProfitDistribution extends Model implements Auditable
{
    /** @use HasFactory<ProfitDistributionFactory> */
    use HasFactory;

    use RecordsActivity;

    protected $fillable = [
        'reference',
        'investment_product_id',
        'currency',
        'gross_profit_minor',
        'tax_withholding_bps',
        'performance_fee_bps',
        'status',
        'idempotency_key',
        'distributed_at',
        'distributed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => DistributionStatus::class,
            'gross_profit' => MoneyCast::class.':gross_profit_minor,currency',
            'gross_profit_minor' => 'integer',
            'tax_withholding_bps' => 'integer',
            'performance_fee_bps' => 'integer',
            'distributed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProfitDistribution $distribution): void {
            if (blank($distribution->reference)) {
                $next = (int) (static::max('id') ?? 0) + 1;
                $distribution->reference = sprintf('DST-%05d', $next);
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
     * @return HasMany<DistributionAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(DistributionAllocation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function distributedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }
}

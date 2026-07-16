<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\InvestmentProductType;
use App\Enums\ProductStatus;
use App\Enums\RiskLevel;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Brick\Money\Money;
use Database\Factories\InvestmentProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvestmentProduct extends Model implements Auditable
{
    /** @use HasFactory<InvestmentProductFactory> */
    use HasFactory;

    use RecordsActivity;
    use SoftDeletes;

    protected $fillable = [
        'reference',
        'name',
        'type',
        'risk_level',
        'currency',
        'min_amount_minor',
        'max_amount_minor',
        'duration_days',
        'lock_in_days',
        'expected_return_bps',
        'early_exit_fee_bps',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'type' => InvestmentProductType::class,
            'risk_level' => RiskLevel::class,
            'status' => ProductStatus::class,
            'min_amount' => MoneyCast::class.':min_amount_minor,currency',
            'max_amount' => MoneyCast::class.':max_amount_minor,currency',
            'min_amount_minor' => 'integer',
            'max_amount_minor' => 'integer',
            'expected_return_bps' => 'integer',
            'early_exit_fee_bps' => 'integer',
            'duration_days' => 'integer',
            'lock_in_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InvestmentProduct $product): void {
            if (blank($product->reference)) {
                $next = (int) (static::withTrashed()->max('id') ?? 0) + 1;
                $product->reference = sprintf('PRD-%05d', $next);
            }
        });
    }

    /**
     * @return HasMany<Investment, $this>
     */
    public function investments(): HasMany
    {
        return $this->hasMany(Investment::class);
    }

    /**
     * @return HasMany<FeeRule, $this>
     */
    public function feeRules(): HasMany
    {
        return $this->hasMany(FeeRule::class);
    }

    public function isAmountWithinLimits(Money $amount): bool
    {
        if ($amount->getMinorAmount()->toInt() < (int) $this->min_amount_minor) {
            return false;
        }

        if ($this->max_amount_minor !== null
            && $amount->getMinorAmount()->toInt() > (int) $this->max_amount_minor) {
            return false;
        }

        return true;
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\FeeBasis;
use App\Enums\FeeType;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Brick\Money\Money;
use Database\Factories\FeeRuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A configurable fee attached to an investment product.
 */
class FeeRule extends Model implements Auditable
{
    /** @use HasFactory<FeeRuleFactory> */
    use HasFactory;

    use RecordsActivity;

    protected $fillable = [
        'investment_product_id',
        'name',
        'fee_type',
        'basis',
        'rate_bps',
        'flat_minor',
        'currency',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'fee_type' => FeeType::class,
            'basis' => FeeBasis::class,
            'rate_bps' => 'integer',
            'flat_minor' => 'integer',
            'flat_amount' => MoneyCast::class.':flat_minor,currency',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<InvestmentProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(InvestmentProduct::class, 'investment_product_id');
    }

    /**
     * Compute this fee for a basis amount, in integer minor units.
     */
    public function computeFor(Money $basis): Money
    {
        if ($this->basis === FeeBasis::Flat) {
            return Money::ofMinor((int) ($this->flat_minor ?? 0), $this->currency);
        }

        $minor = intdiv($basis->getMinorAmount()->toInt() * (int) $this->rate_bps, 10_000);

        return Money::ofMinor($minor, $basis->getCurrency());
    }
}

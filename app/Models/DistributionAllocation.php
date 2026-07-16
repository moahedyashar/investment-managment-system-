<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\DistributionAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One investment's slice of a profit distribution: gross share, fee, tax and
 * the net amount actually paid, plus the profit transaction that paid it.
 */
class DistributionAllocation extends Model
{
    /** @use HasFactory<DistributionAllocationFactory> */
    use HasFactory;

    protected $fillable = [
        'profit_distribution_id',
        'investment_id',
        'client_id',
        'currency',
        'gross_share_minor',
        'fee_minor',
        'tax_minor',
        'net_share_minor',
        'transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'gross_share' => MoneyCast::class.':gross_share_minor,currency',
            'fee' => MoneyCast::class.':fee_minor,currency',
            'tax' => MoneyCast::class.':tax_minor,currency',
            'net_share' => MoneyCast::class.':net_share_minor,currency',
            'gross_share_minor' => 'integer',
            'fee_minor' => 'integer',
            'tax_minor' => 'integer',
            'net_share_minor' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProfitDistribution, $this>
     */
    public function distribution(): BelongsTo
    {
        return $this->belongsTo(ProfitDistribution::class, 'profit_distribution_id');
    }

    /**
     * @return BelongsTo<Investment, $this>
     */
    public function investment(): BelongsTo
    {
        return $this->belongsTo(Investment::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}

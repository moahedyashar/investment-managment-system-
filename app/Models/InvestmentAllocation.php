<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvestmentAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentAllocation extends Model
{
    /** @use HasFactory<InvestmentAllocationFactory> */
    use HasFactory;

    protected $fillable = [
        'investment_id',
        'asset_class',
        'strategy',
        'region',
        'weight_bps',
    ];

    protected function casts(): array
    {
        return [
            'weight_bps' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Investment, $this>
     */
    public function investment(): BelongsTo
    {
        return $this->belongsTo(Investment::class);
    }
}

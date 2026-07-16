<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\PerformanceSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A daily snapshot of headline metrics, accumulated by a scheduled job so the
 * dashboard can chart real historical trends.
 */
class PerformanceSnapshot extends Model
{
    /** @use HasFactory<PerformanceSnapshotFactory> */
    use HasFactory;

    protected $fillable = [
        'captured_on',
        'currency',
        'aum_minor',
        'clients_count',
        'active_investments',
        'deposits_minor',
        'withdrawals_minor',
        'fees_minor',
        'net_profit_minor',
    ];

    protected function casts(): array
    {
        return [
            'captured_on' => 'date',
            'aum' => MoneyCast::class.':aum_minor,currency',
            'net_profit' => MoneyCast::class.':net_profit_minor,currency',
            'clients_count' => 'integer',
            'active_investments' => 'integer',
            'aum_minor' => 'integer',
            'deposits_minor' => 'integer',
            'withdrawals_minor' => 'integer',
            'fees_minor' => 'integer',
            'net_profit_minor' => 'integer',
        ];
    }
}

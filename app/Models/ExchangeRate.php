<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Database\Factories\ExchangeRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An admin-managed (or API-fed) FX rate: 1 base = <rate> quote. History is
 * kept; the latest by effective_at wins.
 */
class ExchangeRate extends Model implements Auditable
{
    /** @use HasFactory<ExchangeRateFactory> */
    use HasFactory;

    use RecordsActivity;

    protected $fillable = [
        'base_currency',
        'quote_currency',
        'rate',
        'provider',
        'effective_at',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:10',
            'effective_at' => 'datetime',
        ];
    }

    /**
     * The most recent rate string for a currency pair, or null if none exists.
     */
    public static function latestRate(string $base, string $quote): ?string
    {
        if ($base === $quote) {
            return '1';
        }

        $rate = static::query()
            ->where('base_currency', $base)
            ->where('quote_currency', $quote)
            ->latest('effective_at')
            ->value('rate');

        return $rate !== null ? (string) $rate : null;
    }
}

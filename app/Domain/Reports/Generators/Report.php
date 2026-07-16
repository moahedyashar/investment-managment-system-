<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\Contracts\ReportGenerator;
use Brick\Money\Money;
use Carbon\CarbonImmutable;

/**
 * Shared helpers for report generators (money formatting, period handling).
 */
abstract class Report implements ReportGenerator
{
    protected function money(int $minor, string $currency = 'USD'): string
    {
        return Money::ofMinor($minor, $currency)->formatTo('en_US');
    }

    protected function from(array $filters): ?CarbonImmutable
    {
        return ! empty($filters['from']) ? CarbonImmutable::parse($filters['from'])->startOfDay() : null;
    }

    protected function until(array $filters): ?CarbonImmutable
    {
        return ! empty($filters['until']) ? CarbonImmutable::parse($filters['until'])->endOfDay() : null;
    }

    protected function periodLabel(array $filters): ?string
    {
        $from = $this->from($filters);
        $until = $this->until($filters);

        if ($from === null && $until === null) {
            return 'All time';
        }

        return ($from?->format('M j, Y') ?? '…').' – '.($until?->format('M j, Y') ?? '…');
    }
}

<?php

declare(strict_types=1);

use App\Models\LedgerLine;
use Brick\Money\Money;

it('reads minor units + currency into a Money value object', function () {
    $line = new LedgerLine;
    $line->amount_minor = 12_345;
    $line->currency = 'USD';

    expect($line->amount)->toBeInstanceOf(Money::class)
        ->and($line->amount->getMinorAmount()->toInt())->toBe(12_345)
        ->and($line->amount->getCurrency()->getCurrencyCode())->toBe('USD');
});

it('writes a Money value object back to minor units + currency', function () {
    $line = new LedgerLine;
    $line->amount = Money::ofMinor(500, 'EUR');

    expect($line->amount_minor)->toBe(500)
        ->and($line->currency)->toBe('EUR');
});

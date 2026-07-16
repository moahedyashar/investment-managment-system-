<?php

declare(strict_types=1);

use App\Domain\Distributions\ProportionalAllocator;

it('splits evenly when it divides cleanly', function () {
    expect(ProportionalAllocator::allocate(10, [3, 7]))->toBe([3, 7]);
});

it('distributes the remainder by largest fractional part, ties by order', function () {
    // 100 across three equal weights -> 34, 33, 33 (leftover goes to index 0).
    expect(ProportionalAllocator::allocate(100, [1, 1, 1]))->toBe([34, 33, 33]);
});

it('always sums to the exact total (no leakage)', function () {
    foreach ([[1, 1], [2, 5, 11], [7, 7, 7, 7], [100, 1, 1]] as $weights) {
        $shares = ProportionalAllocator::allocate(1_000_001, $weights);
        expect(array_sum($shares))->toBe(1_000_001);
    }
});

it('returns zeros when there is no weight', function () {
    expect(ProportionalAllocator::allocate(100, [0, 0]))->toBe([0, 0]);
});

<?php

declare(strict_types=1);

use App\Domain\Ping\PingAction;
use App\Domain\Ping\PingResult;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Contracts\Result;

it('resolves an action from the container via run() and returns a typed result', function () {
    $result = PingAction::run('hello');

    expect($result)
        ->toBeInstanceOf(PingResult::class)
        ->and($result)->toBeInstanceOf(Result::class)
        ->and($result->message)->toBe('hello');
});

it('defaults the message and exposes a serializable shape', function () {
    $result = PingAction::run();

    expect($result->message)->toBe('pong')
        ->and($result->toArray())->toHaveKeys(['message', 'responded_at'])
        ->and($result->toArray()['message'])->toBe('pong');
});

it('keeps actions and results behind their marker contracts', function () {
    expect(new PingAction)->toBeInstanceOf(Action::class);
});

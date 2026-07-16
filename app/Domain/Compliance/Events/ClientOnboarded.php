<?php

declare(strict_types=1);

namespace App\Domain\Compliance\Events;

use App\Models\Client;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A client's onboarding was approved (KYC complete, client activated).
 */
final class ClientOnboarded
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Client $client) {}
}

<?php

declare(strict_types=1);

namespace App\Domain\Compliance;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;

/**
 * Marks a document as verified, recording who verified it and when.
 */
final class VerifyDocument implements Action
{
    use AsAction;

    public function handle(Document $document, User $reviewer): Document
    {
        $document->forceFill([
            'status' => DocumentStatus::Verified,
            'verified_by' => $reviewer->getKey(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ])->save();

        return $document;
    }
}

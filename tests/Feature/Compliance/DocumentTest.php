<?php

declare(strict_types=1);

use App\Domain\Compliance\RejectDocument;
use App\Domain\Compliance\VerifyDocument;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;

it('verifies a document and records the reviewer', function () {
    $document = Document::factory()->create();
    $reviewer = User::factory()->create();

    $verified = VerifyDocument::run($document, $reviewer);

    expect($verified->status)->toBe(DocumentStatus::Verified)
        ->and($verified->verified_by)->toBe($reviewer->id)
        ->and($verified->verified_at)->not->toBeNull();
});

it('rejects a document with a reason', function () {
    $document = Document::factory()->create();
    $reviewer = User::factory()->create();

    $rejected = RejectDocument::run($document, $reviewer, 'Illegible scan');

    expect($rejected->status)->toBe(DocumentStatus::Rejected)
        ->and($rejected->rejection_reason)->toBe('Illegible scan');
});

it('flags verified documents that are past expiry', function () {
    Document::factory()->expired()->create();
    Document::factory()->verified()->create(['expires_at' => today()->addYear()]);

    $this->artisan('documents:flag-expired')->assertSuccessful();

    expect(Document::query()->where('status', DocumentStatus::Expired)->count())->toBe(1);
});

it('surfaces documents expiring soon via the scope', function () {
    Document::factory()->expiringSoon(10)->create();
    Document::factory()->verified()->create(['expires_at' => today()->addYear()]);

    expect(Document::query()->expiringSoon()->count())->toBe(1);
});

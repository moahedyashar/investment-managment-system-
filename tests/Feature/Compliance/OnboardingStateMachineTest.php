<?php

declare(strict_types=1);

use App\Domain\Compliance\ApproveOnboarding;
use App\Domain\Compliance\RejectOnboarding;
use App\Domain\Compliance\SubmitForReview;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\DocumentType;
use App\Enums\KycStatus;
use App\Enums\PartyStatus;
use App\Models\Client;
use App\Models\Document;
use App\Models\User;

function clientWithVerifiedKyc(): Client
{
    $client = Client::factory()->pending()->create(['onboarded_at' => null]);

    Document::factory()->verified()->ofType(DocumentType::IdPassport)->for($client, 'documentable')->create();
    Document::factory()->verified()->ofType(DocumentType::ProofOfAddress)->for($client, 'documentable')->create();

    return $client;
}

it('moves a fresh case from pending to in-review on submit', function () {
    $client = Client::factory()->create();

    $case = SubmitForReview::run($client->complianceCase);

    expect($case->status)->toBe(KycStatus::InReview)
        ->and($case->submitted_at)->not->toBeNull();
});

it('approves onboarding and activates the client when KYC is complete', function () {
    $client = clientWithVerifiedKyc();
    $reviewer = User::factory()->create();
    SubmitForReview::run($client->complianceCase);

    $case = ApproveOnboarding::run($client->complianceCase->refresh(), $reviewer);

    expect($case->status)->toBe(KycStatus::Approved)
        ->and($case->reviewed_by)->toBe($reviewer->id)
        ->and($client->refresh()->status)->toBe(PartyStatus::Active);
});

it('refuses to approve when required documents are not verified', function () {
    $client = Client::factory()->create(); // no documents
    $reviewer = User::factory()->create();
    SubmitForReview::run($client->complianceCase);

    ApproveOnboarding::run($client->complianceCase->refresh(), $reviewer);
})->throws(InvalidStateTransition::class);

it('rejects onboarding with a reason', function () {
    $client = Client::factory()->create();
    $reviewer = User::factory()->create();
    SubmitForReview::run($client->complianceCase);

    $case = RejectOnboarding::run($client->complianceCase->refresh(), $reviewer, 'Sanctions match');

    expect($case->status)->toBe(KycStatus::Rejected)
        ->and($case->decision_reason)->toBe('Sanctions match');
});

it('forbids an invalid transition (approving a pending case)', function () {
    $client = clientWithVerifiedKyc();
    $reviewer = User::factory()->create();

    // Case is still Pending (never submitted).
    ApproveOnboarding::run($client->complianceCase, $reviewer);
})->throws(InvalidStateTransition::class);

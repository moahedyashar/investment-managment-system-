<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ComplianceCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ComplianceCasePolicy extends BasePolicy
{
    protected string $subject = 'kyc';

    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) && $this->managesCase($user, $model);
    }

    /**
     * Submitting a client for review is part of relationship management.
     */
    public function submit(User $user, ComplianceCase $case): bool
    {
        return $user->can('client.edit') && $this->managesCase($user, $case);
    }

    /**
     * Approving or rejecting onboarding requires the kyc.approve permission.
     */
    public function decide(User $user, ComplianceCase $case): bool
    {
        return $user->can('kyc.approve');
    }

    protected function managesCase(User $user, Model $case): bool
    {
        if (! $user->isRelationshipManagerScoped()) {
            return true;
        }

        return (int) ($case->client?->relationship_manager_id ?? 0) === (int) $user->getKey();
    }
}

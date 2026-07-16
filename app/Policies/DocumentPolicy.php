<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use App\Support\Authorization\Ability;
use Illuminate\Database\Eloquent\Model;

class DocumentPolicy extends BasePolicy
{
    protected string $subject = 'document';

    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) && $this->managesDocument($user, $model);
    }

    public function update(User $user, Model $model): bool
    {
        return parent::update($user, $model) && $this->managesDocument($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && $this->managesDocument($user, $model);
    }

    /**
     * Verifying / rejecting a document maps to the "approve" ability.
     */
    public function verify(User $user, Document $document): bool
    {
        return $user->can('document.'.Ability::Approve->value);
    }

    public function download(User $user, Document $document): bool
    {
        return $this->view($user, $document);
    }

    protected function managesDocument(User $user, Model $document): bool
    {
        if (! $user->isRelationshipManagerScoped()) {
            return true;
        }

        $owner = $document->getAttribute('documentable') ?? $document->documentable;

        return $owner !== null
            && (int) ($owner->getAttribute('relationship_manager_id') ?? 0) === (int) $user->getKey();
    }
}

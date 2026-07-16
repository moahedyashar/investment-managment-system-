<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Account;
use App\Models\Client;
use App\Models\Document;
use App\Models\Note;
use App\Models\Scopes\RelationshipManagerScope;
use App\Models\Stakeholder;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Str;

/**
 * Shared profile behaviour for {@see Client} and
 * {@see Stakeholder}: a generated human-readable reference, the
 * assigned relationship manager, polymorphic notes and tags, and automatic
 * relationship-manager scoping.
 *
 * Implementers must define {@see referencePrefix()}.
 */
trait HasPartyProfile
{
    public static function bootHasPartyProfile(): void
    {
        static::creating(function ($model): void {
            if (blank($model->reference)) {
                $model->reference = $model->generateReference();
            }
        });

        static::addGlobalScope(new RelationshipManagerScope);
    }

    abstract public function referencePrefix(): string;

    public function generateReference(): string
    {
        $next = (int) (static::withoutGlobalScopes()->withTrashed()->max('id') ?? 0) + 1;

        return sprintf('%s-%05d', $this->referencePrefix(), $next);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function relationshipManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'relationship_manager_id');
    }

    /**
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable')->latest();
    }

    /**
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    /**
     * @return MorphMany<Account, $this>
     */
    public function accounts(): MorphMany
    {
        return $this->morphMany(Account::class, 'owner');
    }

    public function maskedNationalId(): ?string
    {
        if (blank($this->national_id)) {
            return null;
        }

        $value = (string) $this->national_id;

        return Str::mask($value, '•', 0, max(0, strlen($value) - 4));
    }
}

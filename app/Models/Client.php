<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\KycStatus;
use App\Enums\PartyStatus;
use App\Enums\RiskProfile;
use App\Models\Concerns\HasPartyProfile;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An investor. Clients hold wallets and investments (added in later phases) and
 * may have an associated portal login.
 */
class Client extends Model implements Auditable
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    use HasPartyProfile;
    use RecordsActivity;
    use SoftDeletes;

    protected $fillable = [
        'reference',
        'full_name',
        'email',
        'phone',
        'address',
        'nationality',
        'national_id',
        'risk_profile',
        'source_of_funds',
        'status',
        'relationship_manager_id',
        'portal_user_id',
        'onboarded_at',
    ];

    /**
     * National ID is sensitive — keep it out of the audit diff.
     *
     * @var list<string>
     */
    protected array $auditExcept = ['national_id'];

    protected static function booted(): void
    {
        // Every client gets a pending onboarding case on creation.
        static::created(function (Client $client): void {
            $client->complianceCase()->create(['status' => KycStatus::Pending->value]);
        });
    }

    public function referencePrefix(): string
    {
        return 'CLI';
    }

    protected function casts(): array
    {
        return [
            'status' => PartyStatus::class,
            'risk_profile' => RiskProfile::class,
            'onboarded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function portalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'portal_user_id');
    }

    /**
     * @return HasMany<Stakeholder, $this>
     */
    public function stakeholders(): HasMany
    {
        return $this->hasMany(Stakeholder::class);
    }

    /**
     * @return HasMany<Investment, $this>
     */
    public function investments(): HasMany
    {
        return $this->hasMany(Investment::class);
    }

    /**
     * @return HasOne<ComplianceCase, $this>
     */
    public function complianceCase(): HasOne
    {
        return $this->hasOne(ComplianceCase::class);
    }

    /**
     * @return MorphMany<Account, $this>
     */
    public function accounts(): MorphMany
    {
        return $this->morphMany(Account::class, 'owner');
    }

    /**
     * Which KYC-required document types are present and verified, and which are
     * still missing. Drives the compliance checklist.
     *
     * @return array{verified: array<int, string>, missing: array<int, string>, complete: bool}
     */
    public function kycChecklist(): array
    {
        $verifiedTypes = $this->documents()
            ->where('status', DocumentStatus::Verified)
            ->pluck('type')
            ->map(fn ($type): string => $type instanceof DocumentType ? $type->value : (string) $type)
            ->unique();

        $verified = [];
        $missing = [];

        foreach (DocumentType::requiredForKyc() as $required) {
            if ($verifiedTypes->contains($required->value)) {
                $verified[] = $required->value;
            } else {
                $missing[] = $required->value;
            }
        }

        return [
            'verified' => $verified,
            'missing' => $missing,
            'complete' => $missing === [],
        ];
    }
}

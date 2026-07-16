<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PartyStatus;
use App\Enums\StakeholderType;
use App\Models\Concerns\HasPartyProfile;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Database\Factories\StakeholderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A related party (beneficiary, guarantor, director, …). Tracked for
 * compliance and relationship purposes; does not hold wallets or investments.
 */
class Stakeholder extends Model implements Auditable
{
    /** @use HasFactory<StakeholderFactory> */
    use HasFactory;

    use HasPartyProfile;
    use RecordsActivity;
    use SoftDeletes;

    protected $fillable = [
        'reference',
        'full_name',
        'stakeholder_type',
        'email',
        'phone',
        'address',
        'nationality',
        'national_id',
        'source_of_funds',
        'status',
        'relationship_manager_id',
        'client_id',
    ];

    /**
     * @var list<string>
     */
    protected array $auditExcept = ['national_id'];

    public function referencePrefix(): string
    {
        return 'STK';
    }

    protected function casts(): array
    {
        return [
            'status' => PartyStatus::class,
            'stakeholder_type' => StakeholderType::class,
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}

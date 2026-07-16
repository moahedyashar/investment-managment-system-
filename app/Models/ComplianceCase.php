<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\KycStatus;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Database\Factories\ComplianceCaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The onboarding / KYC review for a client. One per client; its status moves
 * through the {@see KycStatus} state machine.
 */
class ComplianceCase extends Model implements Auditable
{
    /** @use HasFactory<ComplianceCaseFactory> */
    use HasFactory;

    use RecordsActivity;

    protected $fillable = [
        'client_id',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'decision_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => KycStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

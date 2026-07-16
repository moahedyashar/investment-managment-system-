<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

/**
 * A securely-stored file (KYC ID, proof of address, contract, …) attached to a
 * client, stakeholder or — later — an investment. Files live on a private disk;
 * downloads are only ever served through short-lived signed URLs.
 */
class Document extends Model implements Auditable
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    use RecordsActivity;
    use SoftDeletes;

    protected $fillable = [
        'type',
        'status',
        'disk',
        'path',
        'original_filename',
        'mime_type',
        'size',
        'expires_at',
        'uploaded_by',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    /**
     * The storage path is a secret pointer — keep it out of the audit diff.
     *
     * @var list<string>
     */
    protected array $auditExcept = ['path'];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentStatus::class,
            'expires_at' => 'date',
            'verified_at' => 'datetime',
            'size' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * A short-lived signed URL for downloading the file. Documents are never
     * exposed by a stable/guessable URL.
     */
    public function temporaryDownloadUrl(int $minutes = 5): string
    {
        return URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes($minutes),
            ['document' => $this->getKey()],
        );
    }

    /**
     * @param  Builder<Document>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', DocumentStatus::Pending);
    }

    /**
     * Verified documents whose expiry falls within the next $days days.
     *
     * @param  Builder<Document>  $query
     */
    public function scopeExpiringSoon(Builder $query, int $days = 30): void
    {
        $query->where('status', DocumentStatus::Verified)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [today(), today()->addDays($days)]);
    }

    /**
     * Verified documents already past their expiry date.
     *
     * @param  Builder<Document>  $query
     */
    public function scopePastExpiry(Builder $query): void
    {
        $query->where('status', DocumentStatus::Verified)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', today());
    }
}

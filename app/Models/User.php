<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationCategory;
use App\Models\Concerns\HasTwoFactorAuthentication;
use App\Support\Audit\Auditable;
use App\Support\Audit\RecordsActivity;
use App\Support\Authorization\RoleName;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements Auditable, FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use HasTwoFactorAuthentication;
    use Notifiable;
    use RecordsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Attributes excluded from the audit-trail diff (never log secrets).
     *
     * @var list<string>
     */
    protected array $auditExcept = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    /**
     * Back-office panel access: the account must be active AND hold at least
     * one back-office (non-Client) role. Super Admins qualify via their role.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->isBackOfficeUser();
    }

    public function isBackOfficeUser(): bool
    {
        return $this->roles->contains(
            fn ($role): bool => $role->name !== RoleName::Client->value,
        );
    }

    public function isClient(): bool
    {
        return $this->hasRole(RoleName::Client->value);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleName::SuperAdmin->value);
    }

    /**
     * True when the user should only ever see the parties assigned to them —
     * i.e. they are a Relationship Manager without any broader oversight role.
     */
    public function isRelationshipManagerScoped(): bool
    {
        return $this->hasRole(RoleName::RelationshipManager->value)
            && ! $this->hasAnyRole([
                RoleName::SuperAdmin->value,
                RoleName::Admin->value,
                RoleName::PortfolioManager->value,
                RoleName::Auditor->value,
            ]);
    }

    public function suspend(): void
    {
        $this->forceFill([
            'is_active' => false,
            'suspended_at' => now(),
        ])->save();
    }

    public function reactivate(): void
    {
        $this->forceFill([
            'is_active' => true,
            'suspended_at' => null,
        ])->save();
    }

    /**
     * @return HasMany<NotificationPreference, $this>
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    /**
     * The delivery channels this user should receive a category on. Falls back
     * to the category defaults when the user has set no explicit preference.
     *
     * @return array<int, string>
     */
    public function notificationChannels(NotificationCategory $category): array
    {
        $preference = $this->notificationPreferences
            ->firstWhere('category', $category);

        return $preference?->enabledChannels() ?? $category->defaultChannels();
    }
}

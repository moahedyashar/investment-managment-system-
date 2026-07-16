<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'mail',
        'database',
    ];

    protected function casts(): array
    {
        return [
            'category' => NotificationCategory::class,
            'mail' => 'boolean',
            'database' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<int, string>
     */
    public function enabledChannels(): array
    {
        return array_values(array_filter([
            $this->mail ? 'mail' : null,
            $this->database ? 'database' : null,
        ]));
    }
}

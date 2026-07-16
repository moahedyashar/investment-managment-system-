<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Settings\Settings;
use Illuminate\Database\Eloquent\Model;

/**
 * A single key/value system setting. Read through the typed
 * {@see Settings} store, not directly.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}

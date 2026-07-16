<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    protected $fillable = ['name', 'color'];

    /**
     * @return MorphToMany<Client, $this>
     */
    public function clients(): MorphToMany
    {
        return $this->morphedByMany(Client::class, 'taggable');
    }

    /**
     * @return MorphToMany<Stakeholder, $this>
     */
    public function stakeholders(): MorphToMany
    {
        return $this->morphedByMany(Stakeholder::class, 'taggable');
    }
}

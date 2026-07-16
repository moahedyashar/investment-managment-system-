<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Note;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    protected $model = Note::class;

    public function definition(): array
    {
        return [
            'notable_type' => (new Client)->getMorphClass(),
            'notable_id' => Client::factory(),
            'author_id' => null,
            'body' => fake()->sentence(12),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Client;
use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'documentable_type' => (new Client)->getMorphClass(),
            'documentable_id' => Client::factory(),
            'type' => fake()->randomElement(DocumentType::cases())->value,
            'status' => DocumentStatus::Pending->value,
            'disk' => 'local',
            'path' => 'documents/'.fake()->uuid().'.pdf',
            'original_filename' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 500_000),
            'expires_at' => null,
            'uploaded_by' => null,
        ];
    }

    public function ofType(DocumentType $type): static
    {
        return $this->state(fn (): array => ['type' => $type->value]);
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'status' => DocumentStatus::Verified->value,
            'verified_at' => now(),
        ]);
    }

    /**
     * Writes a real placeholder PDF to the document's disk so seeded documents
     * are actually downloadable in the demo. Real uploads store their own file;
     * tests don't use this state, so the suite is unaffected.
     */
    public function stored(): static
    {
        return $this->afterCreating(function (Document $document): void {
            // Demo convenience only — tests don't need a real file on disk, and
            // generating one per document would slow the suite needlessly.
            if (app()->runningUnitTests()) {
                return;
            }

            \Illuminate\Support\Facades\Storage::disk($document->disk)->put(
                $document->path,
                \Barryvdh\DomPDF\Facade\Pdf::loadHtml(
                    '<h1>Demo document</h1><p>'.$document->type->value.' · '.$document->original_filename.'</p>'
                )->output(),
            );
        });
    }

    public function expiringSoon(int $days = 15): static
    {
        return $this->verified()->state(fn (): array => ['expires_at' => today()->addDays($days)]);
    }

    public function expired(): static
    {
        return $this->verified()->state(fn (): array => ['expires_at' => today()->subDay()]);
    }
}

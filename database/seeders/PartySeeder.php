<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Compliance\SubmitForReview;
use App\Enums\DocumentType;
use App\Models\Client;
use App\Models\Document;
use App\Models\Note;
use App\Models\Stakeholder;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class PartySeeder extends Seeder
{
    public function run(): void
    {
        $rm = User::query()->where('email', 'rm@example.com')->first();
        $author = User::query()->where('email', 'superadmin@example.com')->first();
        $portalUser = User::query()->where('email', 'client@example.com')->first();

        $tags = collect(['VIP', 'High net worth', 'Watchlist', 'Institutional', 'Retail'])
            ->map(fn (string $name): Tag => Tag::query()->firstOrCreate(['name' => $name]));

        // A dozen clients; roughly half assigned to the demo relationship manager.
        Client::factory()
            ->count(12)
            ->create()
            ->each(function (Client $client, int $index) use ($rm, $tags, $author, $portalUser): void {
                if ($rm && $index % 2 === 0) {
                    $client->update(['relationship_manager_id' => $rm->id]);
                }

                // Link the first client to the demo portal login.
                if ($index === 0 && $portalUser) {
                    $client->update(['portal_user_id' => $portalUser->id]);
                }

                $client->tags()->syncWithoutDetaching(
                    $tags->random(random_int(1, 2))->pluck('id')->all(),
                );

                if ($index % 3 === 0 && $author) {
                    Note::factory()->for($client, 'notable')->create(['author_id' => $author->id]);
                }

                // KYC documents: the first third have both required documents
                // verified and are submitted for review; the rest have a
                // pending upload awaiting verification.
                if ($index < 4) {
                    Document::factory()->verified()->ofType(DocumentType::IdPassport)->for($client, 'documentable')->stored()->create();
                    Document::factory()->verified()->ofType(DocumentType::ProofOfAddress)->for($client, 'documentable')->stored()->create();
                    SubmitForReview::run($client->complianceCase);
                } else {
                    Document::factory()->ofType(DocumentType::IdPassport)->for($client, 'documentable')->stored()->create();
                }

                // Each client has one or two related stakeholders.
                Stakeholder::factory()
                    ->count(random_int(1, 2))
                    ->create([
                        'client_id' => $client->id,
                        'relationship_manager_id' => $client->relationship_manager_id,
                    ]);
            });
    }
}

<?php

declare(strict_types=1);

use App\Models\Document;
use App\Support\Authorization\RoleName;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function storedDocument(): Document
{
    $document = Document::factory()->create(['disk' => 'local', 'path' => 'documents/test.pdf']);
    Storage::disk('local')->put('documents/test.pdf', 'pdf-bytes');

    return $document;
}

it('serves the file over a valid signed URL to an authorized user', function () {
    $admin = userWithRole(RoleName::Admin);
    $document = storedDocument();

    $this->actingAs($admin)
        ->get($document->temporaryDownloadUrl())
        ->assertSuccessful();
});

it('rejects an unsigned download URL', function () {
    $admin = userWithRole(RoleName::Admin);
    $document = storedDocument();

    // Unsigned route (no signature query string) is refused by the signed middleware.
    $this->actingAs($admin)
        ->get(route('documents.download', $document))
        ->assertForbidden();
});

it('forbids an authenticated user without document permission even with a valid signature', function () {
    // A client-role user has no document.view permission.
    $client = userWithRole(RoleName::Client);
    $document = storedDocument();

    $this->actingAs($client)
        ->get($document->temporaryDownloadUrl())
        ->assertForbidden();
});

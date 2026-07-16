<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$total = \App\Models\Investment::count();
$active = \App\Models\Investment::where('status', 'active')->count();
$withInv = \App\Models\Investment::query()->distinct()->orderBy('client_id')->pluck('client_id')->implode(', ');

echo "GLOBAL: investments={$total}  active={$active}\n";
echo "clients with investments: [{$withInv}]\n";
echo str_repeat('-', 40) . "\n";

$c = \App\Models\Client::where('reference', 'CLI-00001')->first();

if ($c === null) {
    echo "NO CLIENT WITH REFERENCE CLI-00001 — the dev DB is not seeded.\n";
} else {
    echo 'client_id   = ' . $c->id . "\n";
    echo 'portal_user = ' . ($c->portal_user_id ?? 'NULL (not linked!)') . "\n";
    echo 'accounts    = ' . $c->accounts()->count() . "\n";
    echo 'investments = ' . $c->investments()->count() . "\n";
    echo 'active inv  = ' . $c->investments()->where('status', 'active')->count() . "\n";
    $acct = $c->accounts()->first();
    echo 'wallet bal  = ' . ($acct ? (string) $acct->balance() : 'n/a') . "\n";
}

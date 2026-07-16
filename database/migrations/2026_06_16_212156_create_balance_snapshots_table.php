<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per account: a fast, lockable running balance. The ledger
        // lines remain the source of truth; this is a derived cache that
        // money-moving Actions lock (SELECT ... FOR UPDATE) before writing.
        Schema::create('balance_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained()->cascadeOnDelete();
            $table->bigInteger('balance_minor')->default(0);
            $table->char('currency', 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_snapshots');
    }
};

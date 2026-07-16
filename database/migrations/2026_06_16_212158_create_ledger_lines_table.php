<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only, immutable entries. No updated_at, no soft deletes; a DB
        // trigger (next migration) rejects UPDATE/DELETE outright. amount_minor
        // is always positive; the direction carries the sign.
        Schema::create('ledger_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->string('direction', 6);
            $table->bigInteger('amount_minor');
            $table->char('currency', 3);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['account_id', 'id']);
        });

        // amount must be strictly positive — sign lives in `direction`.
        DB::statement('ALTER TABLE ledger_lines ADD CONSTRAINT ledger_lines_amount_positive CHECK (amount_minor > 0)');
        DB::statement("ALTER TABLE ledger_lines ADD CONSTRAINT ledger_lines_direction_valid CHECK (direction IN ('debit','credit'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_lines');
    }
};

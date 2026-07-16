<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal header. The balanced ledger lines hang off this; the
        // amount_minor/currency here are the denormalised "headline" amount for
        // display and listing only.
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->string('type')->index();
            $table->string('status')->default('pending')->index();
            $table->bigInteger('amount_minor')->nullable();
            $table->char('currency', 3)->nullable();
            // Re-submitting the same key is a no-op, never a double-spend.
            $table->uuid('idempotency_key')->nullable()->unique();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            // A reversal points back to the transaction it compensates.
            $table->foreignId('reverses_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->text('description')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

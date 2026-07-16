<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->char('base_currency', 3);
            $table->char('quote_currency', 3);
            // High-precision multiplier: 1 base = <rate> quote.
            $table->decimal('rate', 20, 10);
            $table->string('provider')->default('manual');
            $table->timestamp('effective_at')->useCurrent();
            $table->timestamps();

            $table->index(['base_currency', 'quote_currency', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};

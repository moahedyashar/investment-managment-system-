<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profit_distributions', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('investment_product_id')->constrained()->restrictOnDelete();
            $table->char('currency', 3);
            $table->bigInteger('gross_profit_minor');
            $table->integer('tax_withholding_bps')->default(0);
            $table->integer('performance_fee_bps')->default(0);
            $table->string('status')->default('draft')->index();
            $table->uuid('idempotency_key')->nullable()->unique();
            $table->timestamp('distributed_at')->nullable();
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profit_distributions');
    }
};

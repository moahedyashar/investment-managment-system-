<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_products', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->string('name');
            $table->string('type')->index();
            $table->string('risk_level')->default('medium');
            $table->char('currency', 3);
            $table->bigInteger('min_amount_minor')->default(0);
            $table->bigInteger('max_amount_minor')->nullable();
            $table->unsignedInteger('duration_days')->nullable();
            $table->unsignedInteger('lock_in_days')->nullable();
            // Expected annual return and early-exit fee as basis points (integers).
            $table->integer('expected_return_bps')->default(0);
            $table->integer('early_exit_fee_bps')->default(0);
            $table->string('status')->default('draft')->index();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_products');
    }
};

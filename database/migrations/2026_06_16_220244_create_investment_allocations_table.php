<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Allocation lines for managed-portfolio investments (weights in bps).
        Schema::create('investment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_id')->constrained()->cascadeOnDelete();
            $table->string('asset_class');
            $table->string('strategy')->nullable();
            $table->string('region')->nullable();
            $table->unsignedInteger('weight_bps')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_allocations');
    }
};

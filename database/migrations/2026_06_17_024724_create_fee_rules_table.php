<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('fee_type')->index();
            $table->string('basis');                       // principal | profit | flat
            $table->integer('rate_bps')->default(0);       // for percentage bases
            $table->bigInteger('flat_minor')->nullable();  // for flat fees
            $table->char('currency', 3);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_rules');
    }
};

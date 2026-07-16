<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            // System accounts have no owner; client wallets are owned polymorphically.
            $table->nullableMorphs('owner');
            $table->string('purpose')->index();
            $table->string('name');
            $table->char('currency', 3);
            $table->boolean('allow_negative')->default(false);
            $table->string('status')->default('active')->index();
            $table->timestamps();

            $table->index(['purpose', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};

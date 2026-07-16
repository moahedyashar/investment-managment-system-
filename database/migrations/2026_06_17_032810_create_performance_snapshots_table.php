<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per day per currency: a historical record so trends are real,
        // not recomputed from scratch on each dashboard load.
        Schema::create('performance_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->date('captured_on');
            $table->char('currency', 3);
            $table->bigInteger('aum_minor')->default(0);
            $table->unsignedInteger('clients_count')->default(0);
            $table->unsignedInteger('active_investments')->default(0);
            $table->bigInteger('deposits_minor')->default(0);
            $table->bigInteger('withdrawals_minor')->default(0);
            $table->bigInteger('fees_minor')->default(0);
            $table->bigInteger('net_profit_minor')->default(0);
            $table->timestamps();

            $table->unique(['captured_on', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_snapshots');
    }
};

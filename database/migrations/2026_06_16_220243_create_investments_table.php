<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('investment_product_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            // The client wallet funds flow from, and the holding account they flow to.
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('holding_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->char('currency', 3);
            $table->bigInteger('amount_minor');          // committed amount
            $table->bigInteger('funded_minor')->default(0);
            $table->bigInteger('expected_return_minor')->nullable();
            $table->bigInteger('realized_return_minor')->default(0);
            $table->bigInteger('unrealized_return_minor')->default(0);
            $table->string('status')->default('draft')->index();
            $table->date('start_date')->nullable();
            $table->date('maturity_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('exit_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};

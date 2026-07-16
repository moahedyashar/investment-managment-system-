<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            // Primary subject account (deposit/withdrawal target; transfer source)
            // and, for transfers, the destination. Captured on the pending
            // request so approval can post the right ledger lines.
            $table->foreignId('account_id')->nullable()->after('currency')->constrained('accounts')->nullOnDelete();
            $table->foreignId('counter_account_id')->nullable()->after('account_id')->constrained('accounts')->nullOnDelete();

            $table->string('payment_method')->nullable()->after('description');
            $table->string('bank_reference')->nullable()->after('payment_method');

            $table->string('reconciliation_status')->default('unreconciled')->index()->after('bank_reference');
            $table->timestamp('reconciled_at')->nullable()->after('reconciliation_status');
            $table->foreignId('reconciled_by')->nullable()->after('reconciled_at')->constrained('users')->nullOnDelete();

            $table->text('rejection_reason')->nullable()->after('reconciled_by');
            $table->foreignId('rejected_by')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('account_id');
            $table->dropConstrainedForeignId('counter_account_id');
            $table->dropConstrainedForeignId('reconciled_by');
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn([
                'payment_method', 'bank_reference', 'reconciliation_status',
                'reconciled_at', 'rejection_reason',
            ]);
        });
    }
};

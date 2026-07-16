<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stakeholders', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->string('full_name');
            $table->string('stakeholder_type')->index();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('nationality')->nullable();
            $table->string('national_id')->nullable();
            $table->text('source_of_funds')->nullable();
            $table->string('status')->default('pending')->index();
            $table->foreignId('relationship_manager_id')->nullable()->constrained('users')->nullOnDelete();
            // Optional link to the client this stakeholder is related to.
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stakeholders');
    }
};

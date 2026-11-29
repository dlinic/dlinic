<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('account_deletion_requests')) {
            Schema::create('account_deletion_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->string('patient_name');
                $table->string('patient_phone')->nullable();
                $table->string('status', 24)->default('pending')->index();
                $table->text('legal_hold_reason')->nullable();
                $table->text('admin_note')->nullable();
                // Logical reference to central users.id; cross-DB FK constraints fail on isolated tenant databases.
                $table->unsignedBigInteger('reviewed_by')->nullable()->index();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletion_requests');
    }
};

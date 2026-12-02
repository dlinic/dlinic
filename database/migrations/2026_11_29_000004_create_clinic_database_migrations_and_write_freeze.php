<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinics')) {
            Schema::table('clinics', function (Blueprint $table): void {
                if (! Schema::hasColumn('clinics', 'write_frozen_at')) {
                    $table->timestamp('write_frozen_at')->nullable()->after('database_name')->index();
                }
                if (! Schema::hasColumn('clinics', 'write_freeze_reason')) {
                    $table->string('write_freeze_reason', 100)->nullable()->after('write_frozen_at');
                }
            });
        }

        if (! Schema::hasTable('clinic_database_migrations')) {
            Schema::create('clinic_database_migrations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->string('source_database', 100);
                $table->string('target_database', 100);
                $table->string('status', 40)->index();
                $table->string('current_step', 80)->nullable();
                $table->json('completed_tables')->nullable();
                $table->string('backup_path', 500)->nullable();
                $table->string('backup_checksum', 64)->nullable();
                $table->timestamp('backup_verified_at')->nullable();
                $table->json('verification_summary')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('frozen_at')->nullable();
                $table->timestamp('cutover_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_database_migrations');

        if (Schema::hasTable('clinics')) {
            Schema::table('clinics', function (Blueprint $table): void {
                if (Schema::hasColumn('clinics', 'write_freeze_reason')) {
                    $table->dropColumn('write_freeze_reason');
                }
                if (Schema::hasColumn('clinics', 'write_frozen_at')) {
                    $table->dropColumn('write_frozen_at');
                }
            });
        }
    }
};

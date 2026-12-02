<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        $schema->table('users', function (Blueprint $table) {
            $table->string('security_version', 64)->default('1');
        });
        $schema->create('admin_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('security_version', 64);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('last_activity')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'security_version']);
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        $schema->dropIfExists('admin_sessions');
        $schema->table('users', fn (Blueprint $table) => $table->dropColumn('security_version'));
    }
};

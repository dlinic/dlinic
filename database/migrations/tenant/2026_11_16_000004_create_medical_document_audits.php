<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.tenant_connection', 'tenant'));
        if ($schema->hasTable('medical_document_audits')) {
            return;
        }

        $schema->create('medical_document_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->string('document_type', 32);
            $table->unsignedBigInteger('document_id')->index();
            $table->unsignedBigInteger('patient_id')->index();
            $table->string('action', 16);
            $table->string('source', 32)->default('legacy');
            $table->string('actor_type', 64)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->char('file_sha256', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['clinic_id', 'document_type', 'document_id'], 'medical_doc_audits_doc_idx');
        });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.tenant_connection', 'tenant'))
            ->dropIfExists('medical_document_audits');
    }
};

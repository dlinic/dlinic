<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clinic_apps')) return;
        Schema::table('clinic_apps', fn (Blueprint $table) => $table->enum('status', ['draft', 'building', 'ready', 'submitted', 'in_review', 'published', 'rejected', 'failed'])->default('draft')->change());
    }

    public function down(): void
    {
        if (! Schema::hasTable('clinic_apps')) return;
        DB::table('clinic_apps')->where('status', 'failed')->update(['status' => 'draft']);
        Schema::table('clinic_apps', fn (Blueprint $table) => $table->enum('status', ['draft', 'building', 'ready', 'submitted', 'in_review', 'published', 'rejected'])->default('draft')->change());
    }
};

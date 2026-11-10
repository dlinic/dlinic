<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                // clinic_videos table
                if (Schema::connection($connection)->hasTable('clinic_videos')) {
                    if (!Schema::connection($connection)->hasColumn('clinic_videos', 'moderation_status')) {
                        Schema::connection($connection)->table('clinic_videos', function (Blueprint $table) {
                            $table->string('moderation_status')->default('approved')->after('expires_at')->index();
                        });
                    }
                    if (!Schema::connection($connection)->hasColumn('clinic_videos', 'moderation_reason')) {
                        Schema::connection($connection)->table('clinic_videos', function (Blueprint $table) {
                            $table->text('moderation_reason')->nullable()->after('moderation_status');
                        });
                    }
                }

                // stories table
                if (Schema::connection($connection)->hasTable('stories')) {
                    if (!Schema::connection($connection)->hasColumn('stories', 'moderation_status')) {
                        Schema::connection($connection)->table('stories', function (Blueprint $table) {
                            $table->string('moderation_status')->default('approved')->after('expires_at')->index();
                        });
                    }
                    if (!Schema::connection($connection)->hasColumn('stories', 'moderation_reason')) {
                        Schema::connection($connection)->table('stories', function (Blueprint $table) {
                            $table->text('moderation_reason')->nullable()->after('moderation_status');
                        });
                    }
                }

                // qa_questions table
                if (Schema::connection($connection)->hasTable('qa_questions')) {
                    if (!Schema::connection($connection)->hasColumn('qa_questions', 'moderation_reason')) {
                        Schema::connection($connection)->table('qa_questions', function (Blueprint $table) {
                            $table->text('moderation_reason')->nullable()->after('status');
                        });
                    }
                }
            } catch (\Throwable $e) {
                // Ignore connection errors
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('clinic_videos')) {
                    Schema::connection($connection)->table('clinic_videos', function (Blueprint $table) {
                        $table->dropColumn(['moderation_status', 'moderation_reason']);
                    });
                }
                if (Schema::connection($connection)->hasTable('stories')) {
                    Schema::connection($connection)->table('stories', function (Blueprint $table) {
                        $table->dropColumn(['moderation_status', 'moderation_reason']);
                    });
                }
                if (Schema::connection($connection)->hasTable('qa_questions')) {
                    Schema::connection($connection)->table('qa_questions', function (Blueprint $table) {
                        $table->dropColumn(['moderation_reason']);
                    });
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};

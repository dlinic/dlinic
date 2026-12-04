<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        if ($schema->getConnection()->getDriverName() !== 'mysql' || ! $schema->hasTable('notifications')) {
            return;
        }
        if ($schema->hasColumn('notifications', 'perf_notification_category')
            || $schema->hasIndex('notifications', 'perf_notifications_owner_category')) {
            throw new \RuntimeException('Notification category index names are already in use; ownership cannot be verified.');
        }
        // The original JSON predicate remains in queries. These keys are
        // only a prefilter for the four built-in admin notification types.
        $type = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.type'))";
        $expression = "CASE WHEN JSON_VALID(data) THEN CASE WHEN {$type} = 'clinic_created' THEN 1 WHEN {$type} = 'clinic_app_build' THEN 2 WHEN {$type} = 'subscription_alert' THEN 3 WHEN {$type} = 'general' THEN 4 ELSE NULL END ELSE NULL END";
        $schema->table('notifications', fn (Blueprint $table) => $table->unsignedTinyInteger('perf_notification_category')->virtualAs($expression));
        $schema->table('notifications', fn (Blueprint $table) => $table->index(
            ['notifiable_type', 'notifiable_id', 'perf_notification_category', 'read_at', 'created_at'],
            'perf_notifications_owner_category'
        ));
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        if ($schema->getConnection()->getDriverName() !== 'mysql' || ! $schema->hasTable('notifications')) {
            return;
        }
        if ($schema->hasIndex('notifications', 'perf_notifications_owner_category')) {
            $schema->table('notifications', fn (Blueprint $table) => $table->dropIndex('perf_notifications_owner_category'));
        }
        if ($schema->hasColumn('notifications', 'perf_notification_category')) {
            $schema->table('notifications', fn (Blueprint $table) => $table->dropColumn('perf_notification_category'));
        }
    }
};

<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use Illuminate\Database\Connection;
use Modules\Clinic\Models\ClinicStaff;

/** Inspects and removes only the disposable setup rows of a frozen clinic. */
final class ClinicDeletionCleanup
{
    private const SETUP_TABLES = ['roles', 'clinic_staff', 'clinic_features', 'clinic_apps'];
    private const RETAINED_TABLES = ['activity_logs', 'media_storage_entries'];
    private const CLEANUP_CHILDREN = ['role_permission', 'personal_access_tokens', 'device_tokens'];

    public function additionalBlockers(Connection $db, int $clinicId): array
    {
        $schema = $db->getSchemaBuilder();
        $layout = \App\Support\SchemaSnapshot::of($db);
        $blockers = [];
        foreach ($schema->getTableListing(null, false) as $table) {
            if (in_array($table, [...self::SETUP_TABLES, ...self::RETAINED_TABLES, ...self::CLEANUP_CHILDREN], true)) {
                continue;
            }
            if ($layout->hasColumn($table, 'clinic_id')) {
                $count = $db->table($table)->where('clinic_id', $clinicId)->count();
                if ($count > 0) {
                    $blockers['table:'.$table] = ['label' => $table, 'count' => $count];
                }
            }
            foreach ($layout->foreignKeys($table) as $foreignKey) {
                $parent = $foreignKey['foreign_table'];
                if (! in_array($parent, self::SETUP_TABLES, true)
                    || $foreignKey['foreign_columns'] !== ['id'] || count($foreignKey['columns']) !== 1) {
                    continue;
                }
                $count = $db->table($table)->whereIn($foreignKey['columns'][0],
                    $db->table($parent)->select('id')->where('clinic_id', $clinicId))->count();
                if ($count > 0) {
                    $blockers['reference:'.$table.':'.$foreignKey['columns'][0]] = ['label' => $table, 'count' => $count];
                }
            }
        }

        if ($schema->hasTable('clinic_apps')) {
            $count = $db->table('clinic_apps')->where('clinic_id', $clinicId)->where(function ($query): void {
                $query->where('status', '!=', 'draft')->orWhereNotNull('icon')->orWhereNotNull('splash_screen')
                    ->orWhereNotNull('build_number')->orWhereNotNull('build_logs')->orWhereNotNull('build_artifacts');
            })->count();
            if ($count > 0) $blockers['published_apps'] = ['label' => __('تطبيقات تم بناؤها أو نشرها'), 'count' => $count];
        }
        if ($schema->hasTable('clinic_staff')) {
            $count = $db->table('clinic_staff')->where('clinic_id', $clinicId)
                ->where(fn ($query) => $query->where('staff_type', '!=', 'doctor')->orWhereNotNull('avatar'))->count();
            $extraDoctors = max(0, $db->table('clinic_staff')->where('clinic_id', $clinicId)->where('staff_type', 'doctor')->count() - 1);
            if ($count + $extraDoctors > 0) $blockers['additional_staff'] = ['label' => __('حسابات أو ملفات إضافية للطاقم'), 'count' => $count + $extraDoctors];
        }
        if ($schema->hasTable('roles')) {
            $count = $db->table('roles')->where('clinic_id', $clinicId)->where('is_default', false)->count();
            if ($count > 0) $blockers['additional_roles'] = ['label' => __('أدوار مخصصة'), 'count' => $count];
        }
        return $blockers;
    }

    public function removeSetupRows(Connection $db, int $clinicId): void
    {
        $schema = $db->getSchemaBuilder();
        $staffIds = $db->table('clinic_staff')->select('id')->where('clinic_id', $clinicId);
        foreach (['personal_access_tokens', 'device_tokens'] as $table) {
            if ($schema->hasTable($table)) {
                $db->table($table)->whereIn('tokenable_type', [ClinicStaff::class, \App\Models\ClinicStaff::class])
                    ->whereIn('tokenable_id', clone $staffIds)->delete();
            }
        }
        if ($schema->hasTable('role_permission')) {
            $db->table('role_permission')->whereIn('role_id', $db->table('roles')->select('id')->where('clinic_id', $clinicId))->delete();
        }
        foreach (['clinic_staff', 'clinic_features', 'clinic_apps', 'roles'] as $table) {
            if ($schema->hasTable($table)) {
                $db->table($table)->where('clinic_id', $clinicId)->delete();
            }
        }
    }
}

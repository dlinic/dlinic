<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;

/**
 * The staff permission to open patients' medical records (EMR, diet instructions,
 * lab reports, prescription files), kept apart from the patient directory
 * (view_patients) and from booking management (manage_appointments).
 *
 * The doctor always has it. Both the central and the tenant database keep a copy
 * of the permissions table with the same ids, so the row is written to both.
 */
final class MedicalRecordsPermission
{
    public const KEY = 'view_medical_records';

    /** Roles holding one of these clinical permissions get the new one when it is added. */
    public const CLINICAL_KEYS = ['manage_patients', 'manage_prescriptions', 'prescribe_medications'];

    /** @return array<string, mixed> */
    public static function row(): array
    {
        return [
            'name' => 'عرض الملف الطبي للمرضى',
            'name_en' => 'View patients\' medical records',
            'description' => 'فتح الملف الطبي والتعليمات الغذائية والتحاليل والروشتات الخاصة بالمرضى.',
            'description_en' => 'Open patients\' medical records, diet instructions, lab reports and prescriptions.',
            'is_active' => true,
        ];
    }

    /** The directory permission no longer covers medical records: its name says so. */
    public static function directoryRow(): array
    {
        return [
            'name' => 'عرض بيانات المرضى',
            'name_en' => 'View patient details',
            'description' => 'الاطلاع على بيانات التواصل وتاريخ حجوزات المرضى، من غير الملف الطبي.',
            'description_en' => 'See patients\' contact details and booking history, without the medical record.',
        ];
    }

    /**
     * Write the permission to one database's permissions table, using $id when given
     * and still free so both copies keep the same id.
     */
    public static function sync(ConnectionInterface $db, ?int $id = null): int
    {
        $now = now();
        $existing = $db->table('permissions')->where('key', self::KEY)->value('id');
        if ($existing) {
            $db->table('permissions')->where('id', $existing)->update(self::row() + ['updated_at' => $now]);
        } else {
            $insert = ['key' => self::KEY] + self::row() + ['created_at' => $now, 'updated_at' => $now];
            if ($id !== null && ! $db->table('permissions')->where('id', $id)->exists()) {
                $insert['id'] = $id;
            }
            $existing = $db->table('permissions')->insertGetId($insert);
        }

        $db->table('permissions')->where('key', 'view_patients')->update(self::directoryRow() + ['updated_at' => $now]);

        return (int) $existing;
    }

    /** The clinic store was removed: its permission goes too, with every role's grant of it. */
    public static function dropStorePermission(ConnectionInterface $db, bool $withRoleGrants): void
    {
        $ids = $db->table('permissions')->where('key', 'manage_store')->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }
        if ($withRoleGrants) {
            $db->table('role_permission')->whereIn('permission_id', $ids)->delete();
        }
        $db->table('permissions')->whereIn('id', $ids)->delete();
    }
}

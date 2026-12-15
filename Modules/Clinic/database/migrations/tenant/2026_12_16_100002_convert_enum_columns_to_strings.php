<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ENUM columns become VARCHAR with the same values, default, null rule and collation.
 * Adding a status no longer needs a table rebuild (each new value was an ALTER TABLE),
 * and the app's validation already decides which values are allowed. Runs on this
 * migration's own database (central or the clinic database), MySQL / MariaDB only.
 */
return new class extends Migration
{
    /**
     * Only this database's own (clinic) tables. When both share one database (tests, a single
     * server) the other side's tables are never altered here: a clinic being created holds
     * them open, and an ALTER on them would wait for it forever.
     */
    private const TABLES = ['appointments', 'branches', 'chat_messages', 'clinic_apps', 'clinic_billing', 'clinic_staff', 'clinic_video_settings', 'device_tokens', 'patient_otps', 'patients', 'support_tickets', 'video_calls', 'video_calls_schedules'];

    public function up(): void
    {
        $connection = DB::connection();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $columns = $connection->select(
            'select table_name as t, column_name as c, column_type as type, is_nullable as nullable,
                    column_default as def, collation_name as coll, column_comment as comment
             from information_schema.columns
             where table_schema = database() and data_type = ?
               and table_name in ('.implode(',', array_fill(0, count(self::TABLES), '?')).')',
            ['enum', ...self::TABLES]
        );

        foreach ($columns as $column) {
            // Room for the longest allowed value, never shorter than 32.
            preg_match_all("/'((?:[^']|'')*)'/", (string) $column->type, $values);
            $length = max(32, ...array_map(fn ($v) => mb_strlen(str_replace("''", "'", $v)), $values[1] ?: ['']));

            $sql = sprintf('ALTER TABLE `%s` MODIFY `%s` VARCHAR(%d)', $column->t, $column->c, $length);
            if ($column->coll) {
                $sql .= ' COLLATE '.$column->coll;
            }
            $sql .= $column->nullable === 'YES' ? ' NULL' : ' NOT NULL';

            $default = $column->def;
            if ($default !== null && strtoupper((string) $default) !== 'NULL') {
                // MariaDB reports string defaults quoted ('pending'), MySQL without quotes.
                $default = preg_replace("/^'(.*)'$/s", '$1', (string) $default);
                $sql .= ' DEFAULT '.$connection->getPdo()->quote(str_replace("''", "'", $default));
            } elseif ($column->nullable === 'YES') {
                $sql .= ' DEFAULT NULL';
            }
            if ((string) $column->comment !== '') {
                $sql .= ' COMMENT '.$connection->getPdo()->quote((string) $column->comment);
            }

            $connection->statement($sql);
        }
    }

    public function down(): void
    {
        // Not turned back into ENUM: the values stay the same, so nothing depends on it.
    }
};

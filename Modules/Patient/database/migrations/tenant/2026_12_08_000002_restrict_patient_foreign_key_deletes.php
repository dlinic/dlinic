<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Protect financial and medical history tables from accidental hard-delete cascades.
 *
 * Replaces `ON DELETE CASCADE` on `patient_id` foreign keys with `ON DELETE RESTRICT`
 * so a hard `DELETE` / `forceDelete()` on `patients` cannot silently wipe payments,
 * appointments, prescriptions, lab reports, or chat conversations.
 * Patient account deletion uses anonymization (`AccountDeletionRequestService`)
 * and SoftDeletes instead of hard deletion.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const TABLES = [
        'payments',
        'appointments',
        'prescriptions',
        'lab_reports',
        'chat_conversations',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            $this->replacePatientForeignKey($tableName, 'restrict');
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            $this->replacePatientForeignKey($tableName, 'cascade');
        }
    }

    private function replacePatientForeignKey(string $tableName, string $onDelete): void
    {
        if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'patient_id')) {
            return;
        }

        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = $connection->getDatabaseName();
            $constraints = DB::connection($connection->getName())->select(
                'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$database, $tableName, 'patient_id']
            );

            Schema::table($tableName, function (Blueprint $table) use ($constraints, $onDelete): void {
                foreach ($constraints as $constraint) {
                    if (! empty($constraint->CONSTRAINT_NAME)) {
                        $table->dropForeign($constraint->CONSTRAINT_NAME);
                    }
                }

                $fk = $table->foreign('patient_id')->references('id')->on('patients');
                if ($onDelete === 'restrict') {
                    $fk->restrictOnDelete();
                } else {
                    $fk->cascadeOnDelete();
                }
            });

            return;
        }

        if ($driver === 'sqlite') {
            Schema::table($tableName, function (Blueprint $table) use ($onDelete): void {
                $table->dropForeign(['patient_id']);

                $fk = $table->foreign('patient_id')->references('id')->on('patients');
                if ($onDelete === 'restrict') {
                    $fk->restrictOnDelete();
                } else {
                    $fk->cascadeOnDelete();
                }
            });
        }
    }
};

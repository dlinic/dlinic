<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments') && ! $this->hasIndex('appointments', 'appointments_doctor_slot_idx')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->index(
                    ['clinic_staff_id', 'appointment_date', 'start_time'],
                    'appointments_doctor_slot_idx'
                );
            });
        }

        if (Schema::hasTable('slot_reservations') && ! $this->hasIndex('slot_reservations', 'slot_reservations_doctor_slot_unique')) {
            Schema::table('slot_reservations', function (Blueprint $table): void {
                $table->unique(
                    ['clinic_id', 'clinic_staff_id', 'appointment_date', 'start_time'],
                    'slot_reservations_doctor_slot_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('slot_reservations') && $this->hasIndex('slot_reservations', 'slot_reservations_doctor_slot_unique')) {
            Schema::table('slot_reservations', function (Blueprint $table): void {
                $table->dropUnique('slot_reservations_doctor_slot_unique');
            });
        }

        if (Schema::hasTable('appointments') && $this->hasIndex('appointments', 'appointments_doctor_slot_idx')) {
            // MySQL may be using this index for the clinic_staff_id foreign key: give the key its own index first.
            if (Schema::getConnection()->getDriverName() !== 'sqlite'
                && ! $this->hasIndex('appointments', 'appointments_clinic_staff_id_index')) {
                Schema::table('appointments', function (Blueprint $table): void {
                    $table->index('clinic_staff_id', 'appointments_clinic_staff_id_index');
                });
            }

            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropIndex('appointments_doctor_slot_idx');
            });
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::connection($connection->getName())->select("PRAGMA index_list('{$table}')");
            foreach ($rows as $row) {
                if (($row->name ?? null) === $indexName) {
                    return true;
                }
            }

            return false;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $database = $connection->getDatabaseName();
            $row = DB::connection($connection->getName())->selectOne(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$database, $table, $indexName]
            );

            return $row !== null;
        }

        return false;
    }
};

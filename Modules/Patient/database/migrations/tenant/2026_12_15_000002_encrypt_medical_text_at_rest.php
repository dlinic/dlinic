<?php

use App\Casts\EncryptedText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Encrypts medical text already in the clinic database (the models encrypt
 * everything written from now on). Columns become MEDIUMTEXT because the
 * encrypted form is about twice as long. Rows already encrypted are skipped,
 * so running it again is harmless.
 *
 * Needs the same APP_KEY forever: without it these columns cannot be read.
 */
return new class extends Migration
{
    private const COLUMNS = [
        ['patients', 'notes'],
        ['prescriptions', 'notes'],
        ['lab_reports', 'notes'],
        ['appointments', 'notes'],
        ['chat_messages', 'message'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            // Only alter when needed: a second run (or a test transaction) must
            // not hit an ALTER, which commits implicitly in MySQL.
            if (strtolower(Schema::getColumnType($table, $column)) !== 'mediumtext') {
                Schema::table($table, function (Blueprint $t) use ($column) {
                    $t->mediumText($column)->nullable()->change();
                });
            }

            DB::table($table)->whereNotNull($column)->where($column, '<>', '')
                ->select(['id', $column])->orderBy('id')
                ->chunkById(500, function ($rows) use ($table, $column) {
                    foreach ($rows as $row) {
                        $value = (string) $row->{$column};
                        if (EncryptedText::looksEncrypted($value)) {
                            continue;
                        }
                        DB::table($table)->where('id', $row->id)
                            ->update([$column => Crypt::encryptString($value)]);
                    }
                });
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table($table)->whereNotNull($column)->where($column, '<>', '')
                ->select(['id', $column])->orderBy('id')
                ->chunkById(500, function ($rows) use ($table, $column) {
                    foreach ($rows as $row) {
                        $value = (string) $row->{$column};
                        if (EncryptedText::looksEncrypted($value)) {
                            DB::table($table)->where('id', $row->id)
                                ->update([$column => EncryptedText::decrypt($value)]);
                        }
                    }
                });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * One conversation per patient in a clinic: two taps (or two devices) starting a chat at
 * the same moment can no longer open two conversations. A database that already holds
 * duplicates is left as it is, with a warning, so the deploy does not stop on it.
 */
return new class extends Migration
{
    private const INDEX = 'chat_conversations_clinic_patient_unique';

    public function up(): void
    {
        if (! Schema::hasTable('chat_conversations') || $this->hasIndex()) {
            return;
        }

        $duplicates = DB::table('chat_conversations')
            ->select('clinic_id', 'patient_id')
            ->whereNotNull('clinic_id')
            ->groupBy('clinic_id', 'patient_id')
            ->havingRaw('COUNT(*) > 1')
            ->limit(1)
            ->exists();
        if ($duplicates) {
            Log::warning('[Migration] chat_conversations has duplicate (clinic_id, patient_id) rows in '.DB::getDatabaseName().'; unique index not added.');

            return;
        }

        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->unique(['clinic_id', 'patient_id'], self::INDEX);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('chat_conversations') && $this->hasIndex()) {
            Schema::table('chat_conversations', function (Blueprint $table) {
                $table->dropUnique(self::INDEX);
            });
        }
    }

    private function hasIndex(): bool
    {
        return collect(Schema::getIndexes('chat_conversations'))->contains(fn ($index) => $index['name'] === self::INDEX);
    }
};

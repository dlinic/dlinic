<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An ended trial that never subscribes is archived after 90 days and deleted after 180, with a
 * warning a week before each. Deleted trials leave only a hash of the doctor's phone, so the same
 * number cannot start a second free trial.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinics')) {
            Schema::table('clinics', function (Blueprint $table): void {
                if (! Schema::hasColumn('clinics', 'archive_reason')) {
                    // 'trial_expired' when the system archived an ended trial (the doctor may still pay);
                    // null or 'admin' when an admin archived the clinic by hand.
                    $table->string('archive_reason', 32)->nullable()->after('archived_at');
                }
                if (! Schema::hasColumn('clinics', 'trial_archive_warned_at')) {
                    $table->timestamp('trial_archive_warned_at')->nullable()->after('trial_converted_at');
                }
                if (! Schema::hasColumn('clinics', 'trial_purge_warned_at')) {
                    $table->timestamp('trial_purge_warned_at')->nullable()->after('trial_archive_warned_at');
                }
            });
        }

        if (! Schema::hasTable('trial_phone_blocks')) {
            Schema::create('trial_phone_blocks', function (Blueprint $table): void {
                $table->id();
                $table->string('phone_hash', 64)->unique();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trial_phone_blocks');

        if (Schema::hasTable('clinics')) {
            Schema::table('clinics', function (Blueprint $table): void {
                foreach (['archive_reason', 'trial_archive_warned_at', 'trial_purge_warned_at'] as $column) {
                    if (Schema::hasColumn('clinics', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};

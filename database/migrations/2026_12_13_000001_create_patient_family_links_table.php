<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Family members: a member is a real patient profile (its own clinic files, prescriptions,
 * bookings) that a guardian account manages. A member added by the family has no password
 * and may have no phone (a child), until they take over their own profile.
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        if (! $schema->hasTable('patient_global_profiles')) {
            return;
        }

        $schema->table('patient_global_profiles', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        if (! $schema->hasTable('patient_family_links')) {
            $schema->create('patient_family_links', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('guardian_profile_id');
                $table->unsignedBigInteger('member_profile_id');
                $table->string('relationship', 20);
                $table->string('status', 20)->default('active'); // active | removed
                // Set when the member took over their own profile: from then on the guardian can still
                // book for them, but medical data is theirs unless they allow the guardian.
                $table->timestamp('member_independent_at')->nullable();
                $table->boolean('guardian_sees_medical')->default(true);
                $table->timestamp('id_reminder_sent_at')->nullable();
                $table->timestamps();

                $table->unique(['guardian_profile_id', 'member_profile_id'], 'family_links_pair_unique');
                $table->index(['member_profile_id', 'status'], 'family_links_member_idx');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        $schema->dropIfExists('patient_family_links');
    }
};

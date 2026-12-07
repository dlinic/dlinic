<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use Database\Seeders\WorkspaceTestClinicsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Tests\TestCase;

class PurgeClinicsCommandTest extends TestCase
{
    use RefreshDatabase;

    private const CLINIC_TABLES = ['clinic_staff', 'roles', 'branches', 'schedules', 'services', 'categories', 'patients', 'clinic_features', 'clinic_billing', 'clinic_coupons'];

    private function seedWorkspaceClinics(): void
    {
        User::factory()->create();
        $this->seed(WorkspaceTestClinicsSeeder::class);
    }

    public function test_dry_run_changes_nothing(): void
    {
        $this->seedWorkspaceClinics();
        $clinic = Clinic::query()->where('slug', 'dr-mona-dermatology')->sole();

        $this->artisan('clinics:purge', ['slugs' => ['dr-mona-dermatology']])
            ->expectsOutputToContain('Dry run only')
            ->assertSuccessful();

        $this->assertNotNull(Clinic::query()->find($clinic->id));
        $this->assertSame(3, ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());
    }

    public function test_force_removes_the_clinic_and_all_its_rows_but_nothing_of_other_clinics(): void
    {
        $this->seedWorkspaceClinics();
        $removed = Clinic::query()->where('slug', 'dr-mona-dermatology')->sole();
        $kept = Clinic::query()->where('slug', 'dr-hesham-cardiology')->sole();
        $keptCounts = $this->counts($kept->id);
        $roleIds = \Illuminate\Support\Facades\DB::table('roles')->where('clinic_id', $removed->id)->pluck('id');
        $this->assertNotEmpty($roleIds);

        $this->artisan('clinics:purge', ['slugs' => ['dr-mona-dermatology'], '--force' => true, '--no-interaction' => true])
            ->assertSuccessful();

        $this->assertNull(Clinic::query()->find($removed->id));
        foreach ($this->counts($removed->id) as $table => $count) {
            $this->assertSame(0, $count, "{$table} still has rows of the deleted clinic.");
        }
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('role_permission')->whereIn('role_id', $roleIds)->count(), 'Pivot rows must go too.');
        $this->assertSame($keptCounts, $this->counts($kept->id), 'The other clinic must be untouched.');

        // Patient only in the deleted clinic loses their account; the shared patient keeps it.
        $this->assertFalse(PatientGlobalProfile::query()->where('phone', '01090000203')->exists());
        $shared = PatientGlobalProfile::query()->where('phone', '01090000201')->sole();
        $this->assertSame(1, Patient::withoutGlobalScopes()->where('global_profile_id', $shared->id)->count());
    }

    public function test_unknown_slug_stops_before_deleting_anything(): void
    {
        $this->seedWorkspaceClinics();
        $this->artisan('clinics:purge', ['slugs' => ['dr-mona-dermatology', 'no-such-clinic'], '--force' => true, '--no-interaction' => true])
            ->assertFailed();

        $this->assertTrue(Clinic::query()->where('slug', 'dr-mona-dermatology')->exists());
    }

    public function test_clinic_with_bookings_payments_reviews_and_chats_is_fully_removed(): void
    {
        $this->seedWorkspaceClinics();
        $clinic = Clinic::query()->where('slug', 'dr-mona-dermatology')->sole();
        $doctor = ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('staff_type', 'doctor')->sole();
        $secretary = ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('staff_type', 'secretary')->sole();
        $patient = Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $branch = \App\Models\Branch::withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();
        $service = \App\Models\Service::withoutGlobalScopes()->where('clinic_id', $clinic->id)->firstOrFail();

        $appointment = \App\Models\Appointment::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id, 'branch_id' => $branch->id, 'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id, 'service_id' => $service->id, 'consultation_type' => 'in_clinic',
            'appointment_date' => now()->subDays(3)->toDateString(), 'start_time' => '12:00:00', 'end_time' => '12:30:00',
            'status' => 'completed', 'payment_method' => 'card', 'payment_status' => 'paid', 'paid_amount' => 400,
        ]);
        \App\Models\Payment::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id, 'appointment_id' => $appointment->id, 'patient_id' => $patient->id,
            'amount' => 400, 'currency' => 'EGP', 'payment_method' => 'card', 'gateway_name' => 'paymob', 'status' => 'paid', 'paid_at' => now(),
        ]);
        \App\Models\Review::withoutGlobalScopes()->create([
            'appointment_id' => $appointment->id, 'patient_id' => $patient->id, 'clinic_id' => $clinic->id,
            'rating' => 5, 'comment' => 'ممتاز', 'is_published' => true,
        ]);
        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'clinic_staff_id' => $secretary->id, 'last_message_at' => now(),
        ]);
        \App\Models\ChatMessage::query()->create([
            'chat_conversation_id' => $conversation->id, 'sender_type' => 'patient', 'sender_id' => $patient->id, 'message' => 'السلام عليكم',
        ]);
        $patient->createToken('test');

        $this->artisan('clinics:purge', ['slugs' => ['dr-mona-dermatology'], '--force' => true, '--no-interaction' => true])
            ->assertSuccessful();

        $schema = \Illuminate\Support\Facades\Schema::getConnection()->getSchemaBuilder();
        foreach ($schema->getTableListing(null, false) as $table) {
            if ($schema->hasColumn($table, 'clinic_id')) {
                $this->assertSame(0, \Illuminate\Support\Facades\DB::table($table)->where('clinic_id', $clinic->id)->count(), "{$table} still has rows of the deleted clinic.");
            }
        }
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('chat_messages')->where('chat_conversation_id', $conversation->id)->count());
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('personal_access_tokens')->where('tokenable_id', $patient->id)
            ->whereIn('tokenable_type', [Patient::class, \App\Models\Patient::class])->count());
        $this->assertTrue(Clinic::query()->where('slug', 'dr-hesham-cardiology')->exists());
    }

    /** @return array<string, int> */
    private function counts(int $clinicId): array
    {
        $counts = [];
        foreach (self::CLINIC_TABLES as $table) {
            $counts[$table] = \Illuminate\Support\Facades\DB::table($table)->where('clinic_id', $clinicId)->count();
        }

        return $counts;
    }
}

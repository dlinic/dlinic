<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use Database\Seeders\WorkspaceTestClinicsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Appointment\Models\ClinicCoupon;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\ClinicPaymentGateway;
use Tests\TestCase;

class WorkspaceTestClinicsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_two_complete_workspace_clinics_and_is_safe_to_rerun(): void
    {
        User::factory()->create();

        $this->seed(WorkspaceTestClinicsSeeder::class);
        $this->seed(WorkspaceTestClinicsSeeder::class); // re-running must not duplicate anything

        $clinics = Clinic::query()->whereIn('slug', ['dr-hesham-cardiology', 'dr-mona-dermatology'])->get();
        $this->assertCount(2, $clinics);

        foreach ($clinics as $clinic) {
            $this->assertSame('workspace', $clinic->app_type);
            $this->assertSame('active', $clinic->status);
            $this->assertTrue($clinic->ends_at->isFuture());
            $this->assertNotEmpty($clinic->workspace_short_code);
            $this->assertNotNull($clinic->specialty_id);

            // Package and every feature a workspace clinic needs, including online payments.
            $billing = ClinicBilling::withoutGlobalScopes()->where('clinic_id', $clinic->id)->sole();
            $this->assertSame('paid', $billing->payment_status);
            $this->assertTrue($clinic->hasFeature('online-payments'));
            $this->assertTrue($clinic->hasFeature('online-booking'));
            $this->assertTrue($clinic->hasFeature('video-consultations'));
            $this->assertFalse($clinic->hasFeature('white-label-app'));

            // One doctor, one nurse, one secretary — active, approved and able to log in.
            $staff = ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->get();
            $this->assertEqualsCanonicalizing(['doctor', 'nurse', 'secretary'], $staff->pluck('staff_type')->all());
            foreach ($staff as $member) {
                $this->assertTrue($member->is_active);
                $this->assertFalse((bool) $member->must_change_password);
                $this->assertTrue(Hash::check(WorkspaceTestClinicsSeeder::PASSWORD, $member->password));
                $this->assertNotNull($member->role_id);
            }
            $doctor = $staff->firstWhere('staff_type', 'doctor');
            $this->assertSame($clinic->doctor_phone, $doctor->phone);
            $this->assertSame('approved', $doctor->kyc_status);

            $this->assertSame(2, $clinic->branches()->withoutGlobalScopes()->count());
            $this->assertSame(4, \App\Models\Service::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_active', true)->count());
            $days = \App\Models\Schedule::withoutGlobalScopes()->where('clinic_id', $clinic->id)
                ->where('clinic_staff_id', $doctor->id)->pluck('day_of_week')->unique()->sort()->values()->all();
            $this->assertEqualsCanonicalizing(['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'], $days);
            $this->assertSame(1, ClinicCoupon::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());

            // Patients joined to this clinic and linked to their Dlinic account.
            $patients = Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)->get();
            $this->assertCount(2, $patients);
            $this->assertTrue($patients->every(fn ($patient): bool => $patient->global_profile_id !== null));

            // Payment keys are entered by hand from the admin panel.
            $this->assertSame(0, ClinicPaymentGateway::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_active', true)->count());
        }

        $shared = PatientGlobalProfile::query()->where('phone', '01090000201')->sole();
        $this->assertTrue(Hash::check(WorkspaceTestClinicsSeeder::PASSWORD, $shared->password));
        $this->assertSame(2, Patient::withoutGlobalScopes()->where('global_profile_id', $shared->id)->count(), 'One patient is joined to both clinics to test switching.');
        $this->assertSame(1, ClinicFeature::withoutGlobalScopes()->where('clinic_id', $clinics->first()->id)
            ->whereHas('feature', fn ($query) => $query->where('key', 'online-payments'))->count());
    }

    public function test_seeded_doctor_staff_and_patients_can_log_in_through_the_real_api(): void
    {
        User::factory()->create();
        $this->seed(WorkspaceTestClinicsSeeder::class);
        $cardiology = Clinic::query()->where('slug', 'dr-hesham-cardiology')->sole();

        foreach (['01090000101', '01090000102', '01090000103', '01090000111'] as $staffPhone) {
            $this->postJson('/api/v1/auth/staff-login', [
                'phone' => $staffPhone,
                'password' => WorkspaceTestClinicsSeeder::PASSWORD,
            ])->assertOk();
        }

        $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01090000201',
            'password' => WorkspaceTestClinicsSeeder::PASSWORD,
            'clinic_id' => $cardiology->id,
            'platform' => 'android',
        ])->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Role;
use App\Models\ClinicStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for the appointment access phone-equality shortcut (H7).
 *
 * canViewAppointment authorizes a patient when actor.phone matches the
 * appointment patient's phone. Because patients.phone is only unique per
 * clinic and the profile editor lets a patient change their phone without
 * verification, that shortcut must never match across clinics. Within the
 * same clinic the shortcut stays: it is the recovery path for patients who
 * booked as guests and registered an account afterwards with the same phone.
 */
class AppointmentPhoneIdentityAccessTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinicA;

    private Clinic $clinicB;

    private string $victimPhone = '01022223399';

    private Patient $crossClinicVictim;

    private Appointment $crossClinicAppointment;

    private Patient $sameClinicVictim;

    private Appointment $sameClinicAppointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinicA = Clinic::create([
            'name' => 'عيادة المهاجم',
            'doctor_name' => 'د. مصطفى عامر',
            'doctor_phone' => '01011112201',
            'slug' => 'attacker-clinic',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'name' => 'عيادة الضحية',
            'doctor_name' => 'د. سعاد مرسي',
            'doctor_phone' => '01022223301',
            'slug' => 'victim-clinic',
            'primary_color' => '#0d9488',
            'status' => 'active',
        ]);

        $branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع الضحية',
            'phone' => '01022223302',
            'address' => 'الجيزة',
            'is_active' => true,
        ]);

        $roleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleB->id,
            'name' => 'د. سعاد مرسي',
            'phone' => '01022223301',
            'password' => bcrypt('Secret123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->crossClinicVictim = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'ضحية عبر العيادات',
            'phone' => $this->victimPhone,
            'password' => bcrypt('Secret123!'),
        ]);

        $this->crossClinicAppointment = Appointment::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $branchB->id,
            'patient_id' => $this->crossClinicVictim->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'booking_code' => 'APT-VICTIM-88',
        ]);

        // Same-clinic scenario: a patient who booked as a guest and later
        // registered with the same phone must keep access to that booking.
        $this->sameClinicVictim = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'ضحية نفس العيادة',
            'phone' => '01022223398',
            'password' => bcrypt('Secret123!'),
        ]);

        $this->sameClinicAppointment = Appointment::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $branchB->id,
            'patient_id' => $this->sameClinicVictim->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'booking_code' => 'APT-SAMECLINIC-88',
        ]);
    }

    public function test_patient_can_clone_any_cross_clinic_phone_via_profile_edit(): void
    {
        $attacker = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المهاجم تجريبي',
            'phone' => '01011112202',
            'password' => bcrypt('Secret123!'),
        ]);

        // The profile editor accepts an arbitrary phone without verification
        // (cross-clinic duplicates are allowed; patients.phone is unique per
        // clinic only). This is the precondition of the H7 scenario.
        $this->actingAs($attacker, 'patient')
            ->post('/mobile/profile/edit', [
                'name' => 'المهاجم تجريبي',
                'phone' => $this->victimPhone,
            ]);

        $this->assertSame($this->victimPhone, $attacker->fresh()->phone);
    }

    public function test_cloned_cross_clinic_phone_grants_no_appointment_access(): void
    {
        // An attacker registered in clinic A cloned the victim's phone.
        $attacker = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المهاجم تجريبي',
            'phone' => $this->victimPhone,
            'password' => bcrypt('Secret123!'),
        ]);

        $resolved = $this->resolveAsPatient($attacker, $this->crossClinicAppointment->id);

        $this->assertNull($resolved, 'A cloned cross-clinic phone must never authorize appointment access.');
    }

    public function test_patient_still_sees_own_appointment_by_identity(): void
    {
        // Sanity guard: the appointment owner keeps access after the fix.
        $resolved = $this->resolveAsPatient($this->crossClinicVictim, $this->crossClinicAppointment->id);

        $this->assertNotNull($resolved);
        $this->assertSame((int) $this->crossClinicAppointment->id, (int) $resolved->id);
    }

    private function resolveAsPatient(Patient $actor, int $appointmentId): ?Appointment
    {
        // Neutral tenant state: mirrors a request where no clinic context was
        // resolved, so no tenant scope filters the appointment patient row.
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $tenantProperty = new \ReflectionProperty(\App\Services\Tenancy\TenantManager::class, 'tenant');
        $tenantProperty->setAccessible(true);
        $tenantProperty->setValue($tenantManager, null);

        $this->actingAs($actor, 'patient');

        return app(\App\Services\Mobile\BookingFlowService::class)
            ->resolveAppointment(null, $appointmentId);
    }
}

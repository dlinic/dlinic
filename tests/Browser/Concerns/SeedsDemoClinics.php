<?php

declare(strict_types=1);

namespace Tests\Browser\Concerns;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;

/**
 * Deterministic fixtures for the Dusk acceptance journeys.
 *
 * The dusk database is a disposable copy of the demo dataset. This trait
 * normalises the two demo clinics, their doctor/patient credentials, and the
 * features the journeys depend on so every run starts from the same state.
 */
trait SeedsDemoClinics
{
    protected const DUSK_PASSWORD = 'Password123';

    protected function demoClinic(string $slug): Clinic
    {
        return Clinic::withoutGlobalScopes()
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /**
     * @return array{primary: Clinic, secondary: Clinic}
     */
    protected function ensureDuskFixtures(): array
    {
        $primary = $this->demoClinic('elamal-pediatrics');
        $secondary = $this->demoClinic('elsherif-dental-center');

        $this->resetPatient($primary->id, '01011223344');
        $this->resetPatient($primary->id, '01555667788');
        $this->resetPatient($secondary->id, '01099887766');
        $this->resetDoctor($primary->id, '01234567890');
        $this->resetDoctor($secondary->id, '01012345678');

        foreach ([$primary, $secondary] as $clinic) {
            foreach (['online-booking', 'video-consultations', 'medical-chat'] as $key) {
                $this->enableFeature($clinic->id, $key);
            }
        }

        return ['primary' => $primary, 'secondary' => $secondary];
    }

    protected function patientForClinic(int $clinicId): Patient
    {
        return Patient::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->orderBy('id')
            ->firstOrFail();
    }

    protected function doctorForClinic(int $clinicId): ClinicStaff
    {
        return ClinicStaff::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->orderBy('id')
            ->firstOrFail();
    }

    protected function resetPatient(int $clinicId, string $phone): Patient
    {
        $patient = Patient::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('phone', $phone)
            ->firstOrFail();

        $patient->forceFill([
            'password' => Hash::make(self::DUSK_PASSWORD),
            'phone_verified_at' => now(),
        ])->save();

        $profile = PatientGlobalProfile::where('phone', $phone)->first();
        if ($profile) {
            $profile->forceFill(['password' => Hash::make(self::DUSK_PASSWORD)])->save();
        }

        return $patient;
    }

    protected function resetDoctor(int $clinicId, string $phone): ClinicStaff
    {
        $doctor = ClinicStaff::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('phone', $phone)
            ->firstOrFail();

        $doctor->forceFill([
            'password' => Hash::make(self::DUSK_PASSWORD),
            'is_active' => true,
            'kyc_status' => 'approved',
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        return $doctor;
    }

    protected function enableFeature(int $clinicId, string $key): void
    {
        $feature = Feature::query()->where('key', $key)->first();
        if (! $feature) {
            return;
        }

        ClinicFeature::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'is_active' => true, 'enabled_at' => now()]
        );
    }

    protected function dismissAppUpdateModal(Browser $browser): void
    {
        $browser->script("document.getElementById('app-update-modal')?.remove();");
    }

    /**
     * Log in through the real login screen and enter the clinic workspace.
     */
    protected function loginAsPatient(Browser $browser, int $clinicId, string $phone = '01011223344'): void
    {
        $browser->visit("/mobile/login?role=patient&clinic_id={$clinicId}")
            ->waitFor('#login-form');
        $this->dismissAppUpdateModal($browser);
        $browser->type('#login-phone-input', $phone)
            ->type('#login-password-input', self::DUSK_PASSWORD)
            ->click('#login-submit-btn')
            ->waitUntil("window.location.pathname === '/mobile/active-doctor'", 25)
            ->waitFor('#active-enter-clinic-btn');

        $this->dismissAppUpdateModal($browser);

        $browser->script("document.getElementById('active-enter-clinic-btn')?.click();");
        $browser->waitUntil("window.location.pathname === '/mobile/home'", 25)
            ->waitFor('#mobile-drawer-container, main', 15);
    }

    /**
     * Log in through the doctor login screen (staff guard).
     */
    protected function loginAsDoctor(Browser $browser, int $clinicId, string $phone = '01234567890'): void
    {
        $browser->visit("/mobile/login?role=doctor&clinic_id={$clinicId}")
            ->waitFor('#login-form');
        $this->dismissAppUpdateModal($browser);
        $browser->type('#login-phone-input', $phone)
            ->type('#login-password-input', self::DUSK_PASSWORD)
            ->click('#login-submit-btn')
            ->waitUntil("window.location.pathname === '/mobile/doctor-admin/dashboard'", 25)
            ->assertPathBeginsWith('/mobile/doctor-admin/dashboard');
    }

    protected function browserAuthToken(Browser $browser): ?string
    {
        return $browser->script("return window.localStorage.getItem('myclinic_auth_token');")[0] ?? null;
    }
}

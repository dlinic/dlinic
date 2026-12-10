<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Services\Mobile\MobileBrowserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Android app signs the patient in through its own session (a stored token id),
 * and that session can resolve to the module's Patient class. Saving from the app
 * used to fail with 401 because the controller only accepted App\Models\Patient.
 */
class AppSessionPatientSaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_signed_in_patient_can_upload_a_lab_report(): void
    {
        Storage::fake('local');
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $modulePatient = \Modules\Patient\Models\Patient::withoutGlobalScopes()->findOrFail($patient->id);
        $token = $modulePatient->createToken('mobile')->accessToken;

        $response = $this->withSession([
            MobileBrowserSession::GUARD_KEY => 'patient',
            MobileBrowserSession::TOKEN_ID_KEY => $token->id,
            MobileBrowserSession::CLINIC_ID_KEY => $clinic->id,
            'active_clinic_id' => $clinic->id,
        ])->post(route('mobile.profile.lab-reports.upload'), [
            'file' => UploadedFile::fake()->create('cbc.pdf', 20, 'application/pdf'),
            'title' => 'CBC',
            'lab_name' => 'Test lab',
            'report_date' => now()->toDateString(),
        ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);

        $this->assertContains($response->status(), [200, 201], $response->getContent());
        $this->assertDatabaseHas('lab_reports', ['patient_id' => $patient->id, 'clinic_id' => $clinic->id, 'title' => 'CBC']);
    }
}

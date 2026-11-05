<?php

namespace Tests\Support;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Database\Seeders\ClinicFlowBaselineSeeder;

trait ClinicFlowTestHelpers
{
    protected function seedClinicFlows(): void
    {
        $this->seed(ClinicFlowBaselineSeeder::class);
    }

    protected function baselineClinic(): Clinic
    {
        return Clinic::where('slug', 'clinic-flow-amal')->firstOrFail();
    }

    protected function baselinePatient(): Patient
    {
        return Patient::withoutGlobalScopes()->where('phone', '01099248764')->firstOrFail();
    }

    protected function baselineDoctor(): ClinicStaff
    {
        return ClinicStaff::withoutGlobalScopes()->where('phone', '01234567890')->firstOrFail();
    }

    protected function assertRedacted(array $payload): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach (['password', 'otp', 'bearer', 'authorization', 'qr_token', 'recovery_url'] as $secret) {
            $this->assertStringNotContainsString($secret, strtolower((string) $json));
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Patient\Models\Patient;
use Tests\TestCase;

class ActivityLogRoleCauserTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_events_logged_with_role_name_resolve_their_causer(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $log = ActivityLog::create([
            'clinic_id' => $clinic->id,
            'causer_type' => 'patient',
            'causer_id' => $patient->id,
            'action' => 'auth.login.success',
            'description' => 'Authentication event: patient',
        ]);

        $causer = ActivityLog::withoutGlobalScopes()->with('causer')->findOrFail($log->id)->causer;

        $this->assertInstanceOf(Patient::class, $causer);
        $this->assertSame($patient->id, $causer->id);
        // New polymorphic writes keep using the class name.
        $this->assertSame(\App\Models\Patient::class, $patient->getMorphClass());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Tests\TestCase;

/**
 * Cross-clinic sweeps (billing expiry, purges, admin reports) run through
 * runInDatabase()/forEachDatabase() with no clinic in context. TenantScope
 * fails closed elsewhere, but these sweeps must still see every clinic.
 *
 * Every test starts from forget(), so the test-wide central bypass in
 * TestCase::setUp() cannot hide a regression the way it does in CLI/queue runs.
 */
class TenantDatabaseSweepTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Clinic, 1: Appointment} */
    private function clinicWithAppointment(string $time): array
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $branch = Branch::factory()->create(['clinic_id' => $clinic->id, 'status' => 'active']);
        $doctor = ClinicStaff::factory()->create([
            'clinic_id' => $clinic->id,
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $appointment = Appointment::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => $time,
            'end_time' => $time,
            'status' => 'confirmed',
        ]);

        return [$clinic, $appointment];
    }

    private function manager(): TenantManager
    {
        return app(TenantManager::class);
    }

    private function databaseName(): string
    {
        $manager = $this->manager();

        return (string) ($manager->getDistinctDatabases()[0] ?? $manager->getDefaultTenantDatabaseName());
    }

    public function test_run_in_database_sees_every_clinic_when_no_tenant_is_active(): void
    {
        [, $a] = $this->clinicWithAppointment('09:00:00');
        [, $b] = $this->clinicWithAppointment('10:00:00');
        $ids = [$a->id, $b->id];

        $this->manager()->forget();

        // Outside a sweep the scope still fails closed.
        $this->assertSame(0, Appointment::whereIn('id', $ids)->count());

        $seen = $this->manager()->runInDatabase(
            $this->databaseName(),
            fn () => Appointment::whereIn('id', $ids)->count()
        );

        $this->assertSame(2, $seen);

        // The bypass is scoped to the callback and does not leak afterwards.
        $this->assertFalse($this->manager()->isCentralBypass());
        $this->assertSame(0, Appointment::whereIn('id', $ids)->count());
    }

    public function test_for_each_database_sees_every_clinic_when_no_tenant_is_active(): void
    {
        [, $a] = $this->clinicWithAppointment('09:00:00');
        [, $b] = $this->clinicWithAppointment('10:00:00');
        $ids = [$a->id, $b->id];

        $this->manager()->forget();

        $results = $this->manager()->forEachDatabase(
            fn () => Appointment::whereIn('id', $ids)->count()
        );

        $this->assertSame(2, array_sum($results));
        $this->assertFalse($this->manager()->isCentralBypass());
    }

    public function test_sweeps_keep_the_active_clinic_filter(): void
    {
        [$clinicA, $a] = $this->clinicWithAppointment('09:00:00');
        [, $b] = $this->clinicWithAppointment('10:00:00');
        $ids = [$a->id, $b->id];

        $this->manager()->forget();

        // Inside runForClinicId() a database run stays limited to that clinic.
        $scoped = $this->manager()->runForClinicId($clinicA->id, fn () => $this->manager()->runInDatabase(
            $this->databaseName(),
            fn () => Appointment::whereIn('id', $ids)->pluck('id')->all()
        ));
        $this->assertSame([$a->id], $scoped);

        // With a resolved request tenant, forEachDatabase keeps that filter too.
        $this->manager()->forget();
        $this->manager()->setTenant($clinicA);
        $results = $this->manager()->forEachDatabase(
            fn () => Appointment::whereIn('id', $ids)->pluck('id')->all()
        );
        $this->assertSame([$a->id], array_merge(...array_values($results)));

        $this->manager()->forget();
    }
}

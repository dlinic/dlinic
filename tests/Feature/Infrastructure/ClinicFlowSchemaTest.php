<?php

namespace Tests\Feature\Infrastructure;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClinicFlowSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('slot_reservations')) {
            $this->artisan('migrate', ['--path' => 'Modules/Appointment/database/migrations/tenant', '--force' => true]);
        }
    }

    public function test_clinic_flow_tables_and_invariants_are_available(): void
    {
        $this->assertTrue(Schema::hasTable('slot_reservations'));
        $this->assertTrue(Schema::hasTable('appointment_histories'));
        $this->assertTrue(Schema::hasColumn('appointments', 'idempotency_key'));
        foreach (['clinic_id', 'branch_id', 'clinic_staff_id', 'appointment_date', 'start_time', 'state'] as $column) {
            $this->assertTrue(Schema::hasColumn('slot_reservations', $column), $column);
        }
        foreach (['appointment_id', 'from_status', 'to_status', 'actor_type', 'actor_id', 'old_slot', 'new_slot'] as $column) {
            $this->assertTrue(Schema::hasColumn('appointment_histories', $column), $column);
        }
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PruneTransientRowsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_expired_codes_and_past_slot_holds_are_removed(): void
    {
        DB::table('patient_otps')->insert([
            ['phone' => '01000000001', 'code' => 'x', 'purpose' => 'registration', 'expires_at' => now()->subDays(5), 'created_at' => now()->subDays(5), 'updated_at' => now()],
            ['phone' => '01000000002', 'code' => 'y', 'purpose' => 'registration', 'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('slot_reservations')->insert([
            ['clinic_id' => 1, 'branch_id' => 1, 'clinic_staff_id' => 1, 'appointment_date' => now()->subDays(10)->toDateString(), 'start_time' => '10:00:00', 'state' => 'held', 'created_at' => now(), 'updated_at' => now()],
            ['clinic_id' => 1, 'branch_id' => 1, 'clinic_staff_id' => 1, 'appointment_date' => now()->addDay()->toDateString(), 'start_time' => '10:00:00', 'state' => 'held', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->artisan('db:prune-transient')->assertSuccessful();

        $this->assertSame(['01000000002'], DB::table('patient_otps')->pluck('phone')->all());
        $this->assertSame([now()->addDay()->toDateString()], DB::table('slot_reservations')->pluck('appointment_date')->map(fn ($d) => substr((string) $d, 0, 10))->all());
    }
}

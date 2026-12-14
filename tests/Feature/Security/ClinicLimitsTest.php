<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Role;
use App\Support\ClinicLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Every clinic: at most 5 branches, and at most 10 staff per branch (the doctor not counted). */
class ClinicLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_sixth_branch_is_refused(): void
    {
        $clinic = Clinic::first() ?? Clinic::factory()->create();
        $existing = Branch::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count();
        for ($i = $existing; $i < ClinicLimits::MAX_BRANCHES - 1; $i++) {
            Branch::create(['clinic_id' => $clinic->id, 'name' => "Branch {$i}", 'address' => 'Cairo', 'is_active' => true]);
        }
        $this->assertNull(ClinicLimits::branchLimitMessage((int) $clinic->id), 'The fifth branch must still fit.');

        Branch::create(['clinic_id' => $clinic->id, 'name' => 'Fifth', 'address' => 'Cairo', 'is_active' => true]);
        $this->assertNotNull(ClinicLimits::branchLimitMessage((int) $clinic->id));
    }

    public function test_an_eleventh_staff_member_on_a_branch_is_refused(): void
    {
        $clinic = Clinic::first() ?? Clinic::factory()->create();
        $branch = Branch::create(['clinic_id' => $clinic->id, 'name' => 'Main', 'address' => 'Cairo', 'is_active' => true]);
        $role = Role::firstOrCreate(['clinic_id' => $clinic->id, 'name' => 'Reception'], ['is_default' => false]);

        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id, 'role_id' => $role->id, 'name' => 'Doctor', 'phone' => '01000000099',
            'password' => bcrypt('password123'), 'staff_type' => 'doctor', 'is_active' => true,
        ]);
        DB::table('staff_branches')->insert(['clinic_staff_id' => $doctor->id, 'branch_id' => $branch->id]);

        $lastId = null;
        for ($i = 0; $i < ClinicLimits::MAX_STAFF_PER_BRANCH; $i++) {
            $staff = ClinicStaff::create([
                'clinic_id' => $clinic->id, 'role_id' => $role->id, 'name' => "Staff {$i}",
                'phone' => sprintf('0101000%04d', $i), 'password' => bcrypt('password123'),
                'staff_type' => 'secretary', 'is_active' => true,
            ]);
            DB::table('staff_branches')->insert(['clinic_staff_id' => $staff->id, 'branch_id' => $branch->id]);
            $lastId = $staff->id;
        }

        // Ten staff plus the doctor: an eleventh staff member does not fit...
        $this->assertNotNull(ClinicLimits::staffLimitMessage((int) $clinic->id, [$branch->id]));
        // ...but editing one of the ten (keeping their branch) is fine.
        $this->assertNull(ClinicLimits::staffLimitMessage((int) $clinic->id, [$branch->id], (int) $lastId));
    }
}

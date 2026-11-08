<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use App\Services\Admin\BranchService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Notification\Models\MobilePatientNotification;
use Tests\TestCase;

class BranchDeactivationNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Clinic $clinic;
    protected Branch $branch;
    protected Patient $patient1;
    protected Patient $patient2;
    protected BranchService $branchService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'name' => 'مجمع الرعاية الطبية',
            'doctor_name' => 'د. هاني عثمان',
            'doctor_phone' => '01012341234',
            'primary_color' => '#0ea5e9',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المهندسين',
            'phone' => '0233445566',
            'address' => 'شارع جامعة الدول العربية، المهندسين',
            'status' => 'active',
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد سمير',
            'phone' => '01011223344',
            'status' => 'active',
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سارة إبراهيم',
            'phone' => '01055667788',
            'status' => 'active',
        ]);

        $this->branchService = app(BranchService::class);
    }

    /**
     * @test
     */
    public function deactivating_branch_sends_reschedule_notifications_to_patients_with_upcoming_appointments(): void
    {
        // 1. Upcoming appointment on the deactivated branch (Tomorrow)
        $futureAppt1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        // 2. Upcoming appointment for patient 2 (Next week)
        $futureAppt2 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'appointment_date' => Carbon::now()->addDays(5)->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'pending',
        ]);

        // 3. Past appointment (Yesterday) - should NOT receive deactivation alert
        $pastAppt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => Carbon::yesterday()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
        ]);

        // 4. Cancelled appointment - should NOT receive alert
        $cancelledAppt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'cancelled',
        ]);

        // Trigger toggleStatus to inactive
        $notified = $this->branchService->notifyPatientsForDeactivatedBranch($this->branch);

        $this->assertEquals(2, $notified);

        // Verify patient 1 received notification
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient1->id,
            'type' => 'branch_deactivation',
            'reference_id' => $futureAppt1->id,
            'action_label' => 'إعادة الجدولة',
        ]);

        // Verify patient 2 received notification
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient2->id,
            'type' => 'branch_deactivation',
            'reference_id' => $futureAppt2->id,
            'action_label' => 'إعادة الجدولة',
        ]);

        // Total notifications created is exactly 2
        $this->assertEquals(2, MobilePatientNotification::where('type', 'branch_deactivation')->count());
    }

    /**
     * @test
     */
    public function deactivating_branch_via_toggle_status_triggers_notifications(): void
    {
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $this->branchService->toggleStatus($this->branch, 'inactive');

        $this->assertEquals('inactive', $this->branch->fresh()->status);
        $this->assertEquals(1, MobilePatientNotification::where('type', 'branch_deactivation')->count());
    }

    /**
     * @test
     */
    public function duplicate_notifications_are_prevented_if_branch_is_toggled_again_same_day(): void
    {
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        // First deactivation
        $this->branchService->toggleStatus($this->branch, 'inactive');
        $this->assertEquals(1, MobilePatientNotification::where('type', 'branch_deactivation')->count());

        // Repeated trigger on same day
        $this->branchService->notifyPatientsForDeactivatedBranch($this->branch);
        $this->assertEquals(1, MobilePatientNotification::where('type', 'branch_deactivation')->count());
    }
}

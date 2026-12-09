<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Payment;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\Service;
use Modules\Appointment\Services\QueueService;
use Modules\Clinic\Models\Branch;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\MedicationRefillRequest;
use Modules\Patient\Models\Prescription;
use Modules\Patient\Services\ClinicPatientService;
use Tests\TestCase;

class DoctorPatientAssignmentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Branch $branchA;

    private Branch $branchB;

    private ClinicStaff $doctorA;

    private ClinicStaff $doctorB;

    private Patient $patientA;

    private Patient $patientB;

    private LabReport $peerLabReport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create(['status' => 'active']);
        $this->branchA = Branch::factory()->create(['clinic_id' => $this->clinic->id]);
        $this->branchB = Branch::factory()->create(['clinic_id' => $this->clinic->id]);
        $this->doctorA = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);
        $this->doctorB = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);
        $this->doctorA->branches()->attach($this->branchA->id);
        $this->doctorB->branches()->attach($this->branchB->id);

        $this->patientA = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
        $this->patientB = Patient::factory()->create(['clinic_id' => $this->clinic->id]);

        $this->assignedAppointment($this->doctorA, $this->patientA, $this->branchA);
        $this->assignedAppointment($this->doctorB, $this->patientB, $this->branchB);

        Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorA->id,
            'title' => 'روشتة الطبيب أ',
            'file_path' => 'prescriptions/doctor-a.pdf',
            'source' => 'doctor_issued',
        ]);
        Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorB->id,
            'title' => 'روشتة الطبيب ب الخاصة',
            'file_path' => 'prescriptions/doctor-b.pdf',
            'source' => 'doctor_issued',
        ]);
        LabReport::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorA->id,
            'title' => 'تحليل الطبيب أ',
            'file_path' => 'lab_reports/doctor-a.pdf',
            'source' => 'doctor_issued',
        ]);
        $this->peerLabReport = LabReport::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patientA->id,
            'doctor_id' => $this->doctorB->id,
            'title' => 'تحليل الطبيب ب الخاص',
            'file_path' => 'lab_reports/doctor-b.pdf',
            'source' => 'doctor_issued',
        ]);
    }

    public function test_doctor_directory_and_emr_are_limited_to_assigned_patients_and_records(): void
    {
        $hub = app(DoctorAdminHubService::class);
        $hub->setActiveDoctorContext($this->clinic, $this->doctorA);

        $directory = $hub->getPatientDirectoryData(['per_page' => 100]);
        $this->assertSame([$this->patientA->id], collect($directory['patients'])->pluck('id')->all());
        $this->assertSame(1, $directory['stats']['total_registered']);
        $this->assertSame(1, $directory['patients'][0]['total_appointments']);

        $emr = $hub->getPatientEmrData($this->patientA->id);
        $this->assertTrue($emr['success']);
        $this->assertSame(['روشتة الطبيب أ'], collect($emr['prescriptions'])->pluck('title')->all());
        $this->assertSame(['تحليل الطبيب أ'], collect($emr['lab_reports'])->pluck('title')->all());
        $this->assertCount(1, $emr['appointments']);
        $this->assertSame($this->doctorA->name, $emr['appointments'][0]['doctor_name']);

        $prescriptionArchive = $hub->getPrescriptionsListData();
        $this->assertSame(['روشتة الطبيب أ'], collect($prescriptionArchive['prescriptions'])->pluck('title')->all());

        $peerCareInstruction = [
            'id' => 'peer-instruction',
            'doctor_id' => $this->doctorB->id,
            'title' => 'توجيه الطبيب ب الخاص',
        ];
        $this->patientA->update(['notes' => ['care_instructions' => [$peerCareInstruction]]]);
        $dietData = $hub->getPatientDietInstructionsData($this->patientA->id);
        $this->assertSame([], $dietData['instructions']);
        $deletePeerInstruction = $hub->deletePatientDietInstruction($this->patientA->id, 'peer-instruction');
        $this->assertFalse($deletePeerInstruction['success']);
        $this->assertSame([$peerCareInstruction], $this->patientA->fresh()->notes['care_instructions']);

        $peerEmr = $hub->getPatientEmrData($this->patientB->id);
        $this->assertFalse($peerEmr['success']);
        $this->assertSame(404, $peerEmr['status_code']);
    }

    public function test_clinic_patient_service_denies_same_clinic_peer_read_and_write(): void
    {
        $service = app(ClinicPatientService::class);

        $directory = $service->listPatients($this->doctorA, [], 100);
        $this->assertSame([$this->patientA->id], collect($directory['data']['patients'])->pluck('id')->all());

        $peerFile = $service->getPatientFile($this->doctorA, $this->patientB->id);
        $this->assertFalse($peerFile['success']);
        $this->assertSame(404, $peerFile['status_code']);

        $oldName = $this->patientB->name;
        $update = $service->updatePatientContact($this->doctorA, $this->patientB->id, ['name' => 'تعديل غير مصرح']);
        $this->assertFalse($update['success']);
        $this->assertSame(404, $update['status_code']);
        $this->assertSame($oldName, $this->patientB->fresh()->name);
    }

    public function test_mobile_patient_routes_hide_peer_patients_and_reject_peer_lab_review(): void
    {
        $this->actingAs($this->doctorA, 'staff')->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctorA->id,
        ]);

        $directory = $this->get(route('mobile.doctor-admin.patients'));
        $directory->assertOk()->assertSee($this->patientA->name)->assertDontSee($this->patientB->name);

        $patientDetails = $this->getJson(route('mobile.doctor-admin.patients.show', ['id' => $this->patientB->id]));
        $this->assertSame(404, $patientDetails->status());

        $peerEmr = $this->get(route('mobile.doctor-admin.patients.emr', ['id' => $this->patientB->id]));
        $this->assertSame(404, $peerEmr->status());
        $peerQuickEmr = $this->getJson(route('mobile.doctor-admin.patients.emr.quick', ['id' => $this->patientB->id]));
        $this->assertSame(404, $peerQuickEmr->status());

        $peerLabReview = $this->postJson(route('mobile.doctor-admin.lab-reports.review', ['id' => $this->peerLabReport->id]), [
            'doctor_notes' => 'تقييم غير مصرح به',
        ]);
        $this->assertSame(404, $peerLabReview->status());
        $this->assertSame($this->doctorB->id, $this->peerLabReport->fresh()->doctor_id);
        $this->assertSame('تحليل الطبيب ب الخاص', $this->peerLabReport->fresh()->title);
    }

    public function test_doctor_cannot_issue_prescription_or_approve_refill_for_peer_patient(): void
    {
        $hub = app(DoctorAdminHubService::class);
        $hub->setActiveDoctorContext($this->clinic, $this->doctorA);

        $before = Prescription::count();
        $result = $hub->storePrescription([
            'patient_id' => $this->patientB->id,
            'title' => 'محاولة روشتة غير مصرح بها',
        ]);
        $this->assertFalse($result['success']);
        $this->assertSame(404, $result['status_code']);
        $this->assertSame($before, Prescription::count());

        $peerPrescription = Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patientB->id,
            'doctor_id' => $this->doctorB->id,
            'title' => 'روشتة قابلة لإعادة الصرف',
            'file_path' => 'prescriptions/refill-peer.pdf',
            'is_refillable' => true,
            'refills_allowed' => 2,
            'refills_used' => 0,
        ]);
        $refill = MedicationRefillRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patientB->id,
            'prescription_id' => $peerPrescription->id,
            'status' => 'pending',
            'patient_note' => 'طلب تجديد',
            'delivery_method' => 'pickup',
        ]);

        $approval = $hub->approveRefillRequest($refill->id, 'موافقة غير مصرح بها');
        $this->assertFalse($approval['success']);
        $this->assertSame(404, $approval['status_code']);
        $this->assertSame('pending', $refill->fresh()->status);
        $this->assertSame(0, (int) $peerPrescription->fresh()->refills_used);
    }

    public function test_doctor_branch_assignment_limits_patient_relationship(): void
    {
        $doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);
        $doctor->branches()->attach($this->branchA->id);
        $branchPatient = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
        $this->assignedAppointment($doctor, $branchPatient, $this->branchB);

        $hub = app(DoctorAdminHubService::class);
        $hub->setActiveDoctorContext($this->clinic, $doctor);

        $emr = $hub->getPatientEmrData($branchPatient->id);
        $this->assertFalse($emr['success']);
        $this->assertSame(404, $emr['status_code']);
    }

    public function test_doctor_hub_appointments_calendar_payments_and_dashboard_are_assignment_scoped(): void
    {
        $ownAppointment = $this->assignedAppointment($this->doctorA, $this->patientA, $this->branchA);
        $ownAppointment->update([
            'status' => 'pending',
            'appointment_date' => today()->toDateString(),
        ]);
        $peerAppointment = $this->assignedAppointment($this->doctorB, $this->patientB, $this->branchB);
        $peerAppointment->update([
            'status' => 'pending',
            'appointment_date' => today()->toDateString(),
        ]);
        $ownPayment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $ownAppointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 125,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'doctor-a-transaction',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $peerPayment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $peerAppointment->id,
            'patient_id' => $this->patientB->id,
            'amount' => 900,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'doctor-b-transaction',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $hub = app(DoctorAdminHubService::class);
        $hub->setActiveDoctorContext($this->clinic, $this->doctorA);

        $pending = $hub->getPendingApprovalsData(Request::create('/mobile/doctor-admin/pending-approvals'));
        $this->assertSame([$ownAppointment->id], collect($pending['pending_appointments'])->pluck('id')->all());

        $dayEvents = $hub->getCalendarDayEvents(Request::create('/mobile/doctor-admin/calendar/day-events', 'GET', [
            'date' => today()->toDateString(),
        ]));
        $this->assertSame([$ownAppointment->id], collect($dayEvents['appointments'])->pluck('id')->all());

        $deniedApproval = $hub->approveAppointment($peerAppointment->id);
        $this->assertFalse($deniedApproval['success']);
        $this->assertSame(404, $deniedApproval['status_code']);
        $this->assertSame('pending', $peerAppointment->fresh()->status);

        $payments = $hub->getPaymentsData();
        $this->assertSame([$ownPayment->id], collect($payments['payments'])->pluck('id')->all());
        $this->assertNotContains($peerPayment->id, collect($payments['payments'])->pluck('id')->all());

        $revenue = $hub->getRevenueReportData(['period' => 'today']);
        $this->assertSame(125.0, $revenue['totals']['raw_paid']);

        $dashboard = $hub->getDashboardData();
        $this->assertSame('1', $dashboard['kpis'][0]['value']);
        $this->assertSame('125', $dashboard['kpis'][1]['value']);
        $this->assertSame(1, $dashboard['pending_approvals_count']);
    }

    public function test_doctor_queue_reads_and_mutations_cannot_cross_doctor_or_branch_assignments(): void
    {
        $ownAppointment = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctorA->id)
            ->firstOrFail();
        $peerAppointment = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctorB->id)
            ->firstOrFail();

        foreach ([$ownAppointment, $peerAppointment] as $index => $appointment) {
            $appointment->update([
                'appointment_date' => today()->toDateString(),
                'queue_number' => $index + 1,
                'queue_status' => 'waiting',
                'status' => 'confirmed',
            ]);
        }

        $queue = app(QueueService::class);
        $ownQueue = $queue->getStaffQueue($this->doctorA, ['date' => today()->toDateString()]);
        $this->assertTrue($ownQueue['success']);
        $this->assertSame([$ownAppointment->id], collect($ownQueue['data'])->pluck('id')->all());

        $foreignClinicQueue = $queue->getStaffQueue($this->doctorA, ['clinic_id' => $this->clinic->id + 1000]);
        $this->assertFalse($foreignClinicQueue['success']);
        $this->assertSame(403, $foreignClinicQueue['status_code']);

        $this->assertSame(404, $queue->checkInPatient($this->doctorA, $peerAppointment->id)['status_code']);
        $this->assertSame(404, $queue->holdPatient($this->doctorA, $peerAppointment->id)['status_code']);
        $this->assertSame(404, $queue->recallPatient($this->doctorA, $peerAppointment->id)['status_code']);
        $this->assertSame(404, $queue->callSpecificPatient($this->doctorA, $peerAppointment->id)['status_code']);
        $this->assertSame(404, $queue->finishConsultation($this->doctorA, $peerAppointment->id)['status_code']);
        $this->assertSame(403, $queue->callNextPatient($this->doctorA, $this->branchB->id, $this->doctorB->id)['status_code']);
        $this->assertSame('waiting', $peerAppointment->fresh()->queue_status);
        $this->assertSame('confirmed', $peerAppointment->fresh()->status);
    }

    public function test_walk_in_requires_real_branch_doctor_and_service_records(): void
    {
        $queue = app(QueueService::class);
        $before = Appointment::withoutGlobalScopes()->where('clinic_id', $this->clinic->id)->count();

        $missingConfiguration = $queue->registerWalkIn($this->doctorA, [
            'patient_name' => 'مريض تجربة',
            'patient_phone' => '01070001001',
        ]);
        $this->assertFalse($missingConfiguration['success']);
        $this->assertSame(422, $missingConfiguration['status_code']);
        $this->assertSame($before, Appointment::withoutGlobalScopes()->where('clinic_id', $this->clinic->id)->count());

        $service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branchA->id,
            'title' => 'كشف تابع للفرع أ',
            'price' => 200,
            'estimated_duration' => '30 دقيقة',
            'is_active' => true,
        ]);

        $wrongBranch = $queue->registerWalkIn($this->doctorA, [
            'patient_name' => 'مريض تجربة',
            'patient_phone' => '01070001001',
            'branch_id' => $this->branchB->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $service->id,
        ]);
        $this->assertFalse($wrongBranch['success']);
        $this->assertSame(422, $wrongBranch['status_code']);

        $created = $queue->registerWalkIn($this->doctorA, [
            'patient_name' => 'مريض تجربة',
            'patient_phone' => '01070001001',
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $service->id,
        ]);
        $this->assertTrue($created['success']);
        $this->assertDatabaseHas('appointments', [
            'id' => $created['data']['appointment_id'],
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $service->id,
        ]);
    }

    private function assignedAppointment(ClinicStaff $doctor, Patient $patient, Branch $branch): Appointment
    {
        return Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'status' => 'confirmed',
            // A fixed date away from today: the factory's random date sometimes landed on
            // today and leaked into the "today" calendar assertions.
            'appointment_date' => today()->addDays(45)->toDateString(),
        ]);
    }
}

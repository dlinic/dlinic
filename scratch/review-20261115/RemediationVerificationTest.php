<?php
declare(strict_types=1);

require_once __DIR__.'/../../tests/Feature/TechnicalAuditRemediationTest.php';

use App\Models\ClinicStaff;
use App\Models\DoctorPayoutRequest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Support\Facades\Storage;

// Independent acceptance checks. Failures are retained as audit evidence.
class RemediationVerificationTest extends \Tests\Feature\TechnicalAuditRemediationTest
{
    private function viewer(): ClinicStaff
    {
        $role = Role::create(['clinic_id'=>$this->clinic->id, 'name'=>'Review viewer', 'key'=>'review_viewer', 'is_system'=>false]);
        $permission = Permission::firstOrCreate(['key'=>'view_patients'], ['name'=>'View', 'description'=>'View only', 'is_active'=>true]);
        $role->permissions()->attach($permission->id);
        return ClinicStaff::create(['clinic_id'=>$this->clinic->id, 'role_id'=>$role->id, 'name'=>'Review viewer', 'email'=>'review-viewer@example.test', 'phone'=>'01012341234', 'password'=>bcrypt('test-password'), 'staff_type'=>'secretary', 'is_active'=>true]);
    }

    private function hub(): DoctorAdminHubService
    {
        $hub = app(DoctorAdminHubService::class);
        $hub->setActiveDoctorContext($this->clinic, $this->doctor);
        return $hub;
    }

    public function test_review_doctor_cannot_approve_own_payout(): void
    {
        $this->markTestSkipped('Project owner confirmed clinics settle Paymob payments directly; internal payout workflow is outside this remediation.');
    }

    public function test_review_web_viewer_cannot_enter_prescription_writer(): void
    {
        $this->app->detectEnvironment(fn ()=>'production');
        $viewer = $this->viewer();
        $user = User::factory()->create(['email'=>$viewer->email]);
        $this->actingAs($user, 'web')->withSession(['active_clinic_id'=>$this->clinic->id])
            ->get('/mobile/doctor-admin/prescriptions/create')->assertForbidden();
    }

    public function test_review_staff_viewer_cannot_manage_qa(): void
    {
        $viewer = $this->viewer();
        \Laravel\Sanctum\Sanctum::actingAs($viewer, ['clinic:'.$this->clinic->id]);
        $this->withHeader('X-Clinic-ID', (string)$this->clinic->id)->getJson('/api/v1/staff/qa/pending')->assertForbidden();
        $this->withHeader('X-Clinic-ID', (string)$this->clinic->id)->getJson('/api/v1/staff/qa/faqs')->assertForbidden();
    }

    public function test_review_prescription_is_not_public(): void
    {
        $result = $this->hub()->storePrescription(['patient_id'=>$this->patient->id, 'title'=>'Review prescription', 'medications'=>[['name'=>'Test', 'dose'=>'1', 'duration'=>'7 days']]]);
        $this->assertTrue($result['success']);
        Storage::disk('public')->assertMissing($result['prescription']->file_path);
    }

    public function test_review_failed_prescription_write_is_not_success(): void
    {
        $disk = \Mockery::mock();
        $disk->shouldReceive('put')->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);
        $result = $this->hub()->storePrescription(['patient_id'=>$this->patient->id, 'title'=>'Failed write']);
        $this->assertFalse($result['success'], 'A failed file write must not report successful issuance');
    }

    public function test_review_directory_honours_second_page(): void
    {
        for ($i=0;$i<30;$i++) {
            Patient::create(['clinic_id'=>$this->clinic->id, 'name'=>'Review '.$i, 'phone'=>'0150000'.str_pad((string)$i,4,'0',STR_PAD_LEFT), 'status'=>'active']);
        }
        $this->app->detectEnvironment(fn ()=>'production');
        $this->actingAs($this->doctor, 'staff')->withSession(['active_clinic_id'=>$this->clinic->id])
            ->get('/mobile/doctor-admin/patients?page=2')->assertOk()
            ->assertViewHas('data', fn ($data)=>$data['current_page']===2 && count($data['patients'])===6);
    }

    public function test_review_chat_job_carries_clinic(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        \Illuminate\Support\Facades\Event::fake();
        $chat = app(\Modules\Chat\Services\ChatService::class);
        $conversation = $chat->getOrCreateConversation($this->patient->id, $this->clinic->id);
        $chat->sendMessage($conversation, $this->patient, ['message'=>'review']);
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendChatMessagePushNotification::class);
        $jobs = \Illuminate\Support\Facades\Queue::pushed(\App\Jobs\SendChatMessagePushNotification::class);
        $this->assertSame($this->clinic->id, $jobs->first()->clinicId);
    }

    public function test_review_changed_idempotency_payload_is_rejected(): void
    {
        $service = app(\App\Services\Booking\AppointmentService::class);
        $data = ['clinic_id'=>$this->clinic->id,'branch_id'=>$this->branch->id,'patient_id'=>$this->patient->id,'clinic_staff_id'=>$this->doctor->id,'appointment_date'=>now()->addDays(3)->format('Y-m-d'),'start_time'=>'11:00','end_time'=>'11:30','idempotency_key'=>'review-payload'];
        $first=$service->bookAppointment($data,$this->patient);
        $this->assertTrue($first['success']);
        $data['start_time']='12:00'; $data['end_time']='12:30';
        $second=$service->bookAppointment($data,$this->patient);
        $this->assertFalse($second['success'], 'Changed payload replays the old booking');
    }

    public function test_review_api_qa_reply_creates_notification(): void
    {
        $question = \Modules\Patient\Models\QaQuestion::create(['clinic_id'=>$this->clinic->id,'patient_id'=>$this->patient->id,'question'=>'Review question','status'=>'pending','is_published'=>false]);
        \Laravel\Sanctum\Sanctum::actingAs($this->doctor,['clinic:'.$this->clinic->id]);
        $this->withHeader('X-Clinic-ID',(string)$this->clinic->id)->postJson('/api/v1/staff/qa/'.$question->id.'/reply',['answer'=>'Review answer','publish'=>false])->assertOk();
        $this->assertDatabaseHas('mobile_patient_notifications',['patient_id'=>$this->patient->id,'reference_id'=>$question->id,'type'=>'qa_reply']);
    }

    public function test_review_view_only_staff_cannot_upload_prescription(): void
    {
        $viewer=$this->viewer();
        \Laravel\Sanctum\Sanctum::actingAs($viewer,['clinic:'.$this->clinic->id]);
        $this->withHeader('X-Clinic-ID',(string)$this->clinic->id)->postJson('/api/v1/patient/prescriptions',[
            'patient_id'=>$this->patient->id,'title'=>'Unauthorized upload',
            'file'=>\Illuminate\Http\UploadedFile::fake()->create('rx.pdf',1,'application/pdf'),
        ])->assertForbidden();
    }

    public function test_review_guest_cannot_write_in_preview(): void
    {
        $response=$this->withSession(['active_clinic_id'=>$this->clinic->id])->postJson('/mobile/doctor-admin/prescriptions',[
            'patient_id'=>$this->patient->id,'title'=>'Guest prescription',
        ]);
        $this->assertDatabaseMissing('prescriptions',['title'=>'Guest prescription']);
        $this->assertContains($response->status(),[401,403]);
    }

    public function test_review_reschedule_refund_uses_original_provider(): void
    {
        $newService=\App\Models\Service::create(['clinic_id'=>$this->clinic->id,'branch_id'=>$this->branch->id,'title'=>'Lower fee','price'=>100,'is_active'=>true]);
        $appointment=\App\Models\Appointment::create(['clinic_id'=>$this->clinic->id,'branch_id'=>$this->branch->id,'patient_id'=>$this->patient->id,'clinic_staff_id'=>$this->doctor->id,'appointment_date'=>now()->addDays(2)->toDateString(),'start_time'=>'10:00','end_time'=>'10:30','status'=>'confirmed','payment_status'=>'paid','paid_amount'=>300,'payment_method'=>'card','booking_code'=>'REVIEW-REFUND']);
        \App\Models\Payment::create(['clinic_id'=>$this->clinic->id,'appointment_id'=>$appointment->id,'patient_id'=>$this->patient->id,'amount'=>300,'currency'=>'SAR','payment_method'=>'card','gateway_name'=>'moyasar','transaction_id'=>'review-original-transaction','status'=>'paid']);
        $selected=null;
        $gateway=\Mockery::mock(\Modules\Payment\Contracts\PaymentGatewayInterface::class);
        $gateway->shouldReceive('refundPayment')->andReturn(['success'=>false,'message'=>'Provider refused']);
        $manager=\Mockery::mock(\Modules\Payment\Services\PaymentManager::class);
        $manager->shouldReceive('forDoctor')->andReturnUsing(function ($doctor,$name) use (&$selected,$gateway) {$selected=$name; return $gateway;});
        $this->app->instance(\Modules\Payment\Services\PaymentManager::class,$manager);
        $result=app(\App\Services\Booking\AppointmentService::class)->rescheduleAppointment($appointment->id,['appointment_date'=>now()->addDays(3)->toDateString(),'start_time'=>'11:00','end_time'=>'11:30','service_id'=>$newService->id],$this->patient);
        $this->assertTrue($result['success'], json_encode($result));
        $this->assertSame('moyasar',$selected,'Refund must use recorded gateway_name');
        $this->assertSame('partial_pending', \App\Models\Payment::where('appointment_id', $appointment->id)->firstOrFail()->refund_type);
        $this->assertSame('paid', $appointment->fresh()->payment_status);
        $this->assertSame('300.00', $appointment->fresh()->paid_amount);
        $again = app(\App\Services\Booking\AppointmentService::class)->rescheduleAppointment(
            $appointment->id,
            ['appointment_date'=>now()->addDays(4)->toDateString(),'start_time'=>'12:00','end_time'=>'12:30','service_id'=>$newService->id],
            $this->patient
        );
        $this->assertFalse($again['success']);
        $this->assertSame('REFUND_PENDING', $again['error_code']);
    }

    public function test_review_viewer_cannot_write_medical_instructions(): void
    {
        $viewer=$this->viewer();
        $this->app->detectEnvironment(fn ()=>'production');
        $response=$this->actingAs($viewer,'staff')->withSession(['active_clinic_id'=>$this->clinic->id,'_token'=>'review-csrf'])->withHeader('X-CSRF-TOKEN','review-csrf')
            ->postJson('/mobile/doctor-admin/patients/'.$this->patient->id.'/diet-instructions',['category'=>'التغذية','title'=>'Viewer instruction','summary'=>'Review only']);
        $response->assertForbidden();
    }

    public function test_review_unchecking_gateway_disables_it(): void
    {
        $hub=$this->hub();
        $hub->saveClinicPaymentMethods(['gateway_active'=>true,'gateway_api_key'=>'review-dummy-key','gateway_integration_card'=>'1']);
        // An unchecked HTML checkbox is absent from the submitted form.
        $hub->saveClinicPaymentMethods(['gateway_api_key'=>'']);
        $gateway=\Modules\Payment\Models\ClinicPaymentGateway::where('clinic_id',$this->clinic->id)->firstOrFail();
        $this->assertFalse($gateway->is_active);
    }
}

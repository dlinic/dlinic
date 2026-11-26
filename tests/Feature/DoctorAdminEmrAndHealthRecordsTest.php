<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\MedicationRefillRequest;
use App\Models\Patient;
use App\Models\Prescription;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use Tests\TestCase;

class DoctorAdminEmrAndHealthRecordsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Patient/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Clinic/database/migrations/tenant']);

        $this->clinic = Clinic::factory()->create([
            'status' => 'active',
            'app_type' => 'workspace',
            'name' => 'عيادة الشفاء المتطورة',
        ]);

        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'name' => 'د. حسام الدين',
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'عمر خالد',
            'phone' => '01011122334',
            'phone_verified_at' => now(),
            'notes' => [
                'allergies' => ['بنسلين', 'سلفا'],
                'chronic_diseases' => ['ضغط الدم المرتفع', 'الربو الشعبي'],
                'blood_group' => 'O+',
                'referral_points' => 120,
            ],
        ]);

        $branch = Branch::factory()->create(['clinic_id' => $this->clinic->id]);
        $this->doctor->branches()->attach($branch->id);
        Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'status' => 'confirmed',
        ]);

        session([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ]);
    }

    /**
     * Test doctor can view prescriptions archive and prescription creation writer screen.
     */
    public function test_doctor_can_view_prescriptions_list_and_create_screen(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.prescriptions'));

        $response->assertOk();
        $response->assertSee('الروشتات الطبية الإلكترونية');

        $createResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.prescriptions.create', ['patient_id' => $this->patient->id]));

        $createResponse->assertOk();
        $createResponse->assertSee('كتابة روشتة إلكترونية');
        $createResponse->assertSee('عمر خالد');
        $createResponse->assertSee('بنسلين');
    }

    /**
     * Test doctor can store a digital prescription and real-time patient notification is issued.
     */
    public function test_doctor_can_store_digital_prescription_and_notifies_patient(): void
    {
        $payload = [
            'patient_id' => $this->patient->id,
            'title' => 'علاج حساسية الصدر والمتابعة الدورية',
            'prescription_date' => now()->toDateString(),
            'is_refillable' => 1,
            'refills_allowed' => 3,
            'general_notes' => 'تناول الدواء بانتظام ومراجعة الطبيب في حالة السعال الشديد',
            'medications' => [
                [
                    'name' => 'فنتولين بخاخ • Ventolin Inhaler',
                    'dose' => '100 mcg',
                    'frequency' => 'بخاخ مرتين يومياً',
                    'duration' => '30 يوم',
                    'instructions' => 'عند اللزوم وقبل بذل مجهود',
                ],
                [
                    'name' => 'سيريتيد • Seretide Diskus',
                    'dose' => '250 mcg',
                    'frequency' => 'استنشاق مرة صباحاً ومساءً',
                    'duration' => '30 يوم',
                    'instructions' => 'المضمضة جيداً بالماء بعد الاستنشاق',
                ],
            ],
        ];

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.prescriptions.store'), $payload);

        $response->assertRedirect(route('mobile.doctor-admin.prescriptions'));

        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'title' => 'علاج حساسية الصدر والمتابعة الدورية',
            'is_refillable' => 1,
            'refills_allowed' => 3,
            'refills_used' => 0,
        ]);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'prescription',
        ]);
    }

    /**
     * Test doctor can view patient EMR standalone screen and quick JSON modal endpoint.
     */
    public function test_doctor_can_view_patient_emr_standalone_and_quick_modal(): void
    {
        // 1. Standalone full EMR view
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.patients.emr', ['id' => $this->patient->id]));

        $response->assertOk();
        $response->assertSee('الملف السريري (EMR)');
        $response->assertSee('عمر خالد');
        $response->assertSee('بنسلين');
        $response->assertSee('ضغط الدم المرتفع');

        // 2. Instant Queue Modal JSON endpoint
        $quickResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->getJson(route('mobile.doctor-admin.patients.emr.quick', ['id' => $this->patient->id]));

        $quickResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('patient.name', 'عمر خالد')
            ->assertJsonPath('patient.chronic_conditions.0', 'ضغط الدم المرتفع');
    }

    /**
     * Test doctor can view refill requests and approve a refill with count increment.
     */
    public function test_doctor_can_view_and_approve_refill_request(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'title' => 'روشتة علاج الضغط المستمر',
            'file_path' => 'prescriptions/test.pdf',
            'is_refillable' => true,
            'refills_allowed' => 3,
            'refills_used' => 0,
        ]);

        $refillRequest = MedicationRefillRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'prescription_id' => $rx->id,
            'status' => 'pending',
            'patient_note' => 'يرجى تجديد صرف كونكور 5 مجم',
            'delivery_method' => 'pickup',
        ]);

        $listResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.refills'));

        $listResponse->assertOk();
        $listResponse->assertSee('طلبات إعادة صرف الدواء');
        $listResponse->assertSee('عمر خالد');
        $listResponse->assertSee('يرجى تجديد صرف كونكور 5 مجم');

        // Doctor approves the refill request
        $approveResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.refills.approve', ['id' => $refillRequest->id]), [
                'doctor_note' => 'تمت الموافقة، التكرار الأول مصرح به.',
            ]);

        $approveResponse->assertRedirect(route('mobile.doctor-admin.refills'));

        $refillRequest->refresh();
        $rx->refresh();

        $this->assertEquals('approved', $refillRequest->status);
        $this->assertEquals(1, $rx->refills_used);
        $this->assertEquals($this->doctor->id, $refillRequest->reviewed_by);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'refill_approved',
        ]);
    }

    /**
     * Test doctor can reject a refill request requiring an in-clinic consultation.
     */
    public function test_doctor_can_reject_refill_request_with_reason(): void
    {
        $rx = Prescription::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'title' => 'مضاد حيوي',
            'file_path' => 'prescriptions/test2.pdf',
            'is_refillable' => false,
            'refills_allowed' => 0,
            'refills_used' => 0,
        ]);

        $refillRequest = MedicationRefillRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'prescription_id' => $rx->id,
            'status' => 'pending',
            'patient_note' => 'أريد تكرار المضاد الحيوي',
            'delivery_method' => 'pickup',
        ]);

        $rejectResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.refills.reject', ['id' => $refillRequest->id]), [
                'reason' => 'غير مصرح بتكرار المضاد الحيوي دون فحص إكلينيكي جديد.',
            ]);

        $rejectResponse->assertRedirect(route('mobile.doctor-admin.refills'));

        $refillRequest->refresh();
        $this->assertEquals('rejected', $refillRequest->status);
        $this->assertStringContainsString('غير مصرح بتكرار المضاد الحيوي', (string) $refillRequest->review_note);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'refill_rejected',
        ]);
    }

    /**
     * Test doctor can view and configure referral program settings and adjust patient reward points.
     */
    public function test_doctor_can_manage_referral_program_and_adjust_points(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.referrals'));

        $response->assertOk();
        $response->assertSee('برنامج الإحالة والمكافآت');

        // Update settings
        $settingsResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.referrals.settings'), [
                'is_enabled' => 1,
                'points_per_referral' => 100,
                'point_cash_value' => 1.5,
                'patient_discount_percent' => 20,
            ]);

        $settingsResponse->assertRedirect(route('mobile.doctor-admin.referrals'));

        // Adjust patient referral points
        $adjustResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.referrals.adjust-points'), [
                'patient_id' => $this->patient->id,
                'points' => 50,
                'reason' => 'مكافأة ولاء إضافية',
            ]);

        $adjustResponse->assertRedirect(route('mobile.doctor-admin.referrals'));

        $this->patient->refresh();
        $this->assertEquals(170, $this->patient->notes['referral_points'] ?? 0);
    }

    /**
     * Test doctor can view and configure clinic payment methods and payout bank accounts.
     */
    public function test_doctor_can_manage_clinic_payment_methods(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.payment-methods'));

        $response->assertOk();
        $response->assertSee('وسائل الدفع ومستحقات العيادة');

        $saveResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post(route('mobile.doctor-admin.payment-methods.save'), [
                'card_enabled' => 1,
                'vodafone_cash_enabled' => 1,
                'instapay_enabled' => 1,
                'cash_on_arrival_enabled' => 1,
                'payout_bank_name' => 'البنك الأهلي المصري',
                'payout_account_holder' => 'د. حسام الدين',
                'payout_iban' => 'EG123456789012345678901234567',
                'payout_wallet_phone' => '01011223344',
                'payout_instapay_ipa' => 'dr.hossam@instapay',
            ]);

        $saveResponse->assertRedirect(route('mobile.doctor-admin.payment-methods'));

        $methodsData = app(DoctorAdminHubService::class)->getClinicPaymentMethodsData();
        $this->assertEquals('البنك الأهلي المصري', $methodsData['methods']['payout_bank_name'] ?? null);
        $this->assertEquals('01011223344', $methodsData['methods']['payout_wallet_phone'] ?? null);
    }

    /**
     * Test patient side screens dynamically reflect referral program and payment methods.
     */
    public function test_patient_side_screens_reflect_referral_and_payment_methods(): void
    {
        $responsePayment = $this->actingAs($this->patient, 'patient')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
            ])
            ->get(route('mobile.profile.payment-methods'));

        $responsePayment->assertOk();
        $responsePayment->assertSee('طرق الدفع والمحافظ');

        $responseReferral = $this->actingAs($this->patient, 'patient')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
            ])
            ->get(route('mobile.profile.referral'));

        $responseReferral->assertOk();
        $responseReferral->assertSee('برنامج المكافآت ونقاط الولاء');
    }

    /**
     * Test patient cannot access doctor admin screens.
     */
    public function test_unauthorized_patient_cannot_access_doctor_admin_screens(): void
    {
        $responseRx = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.doctor-admin.prescriptions'));

        $responseRx->assertRedirect(route('mobile.home'));

        $responseRefills = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.doctor-admin.refills'));

        $responseRefills->assertRedirect(route('mobile.home'));

        $responseReferrals = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.doctor-admin.referrals'));

        $responseReferrals->assertRedirect(route('mobile.home'));
    }
}

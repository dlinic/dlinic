<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileBookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected ClinicStaff $doctor;
    protected Patient $patient1;
    protected Patient $patient2;
    protected Service $service;
    protected string $patient1Token;
    protected string $patient2Token;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'أمراض القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة د. حسام عادل للقلب',
            'doctor_name' => 'د. حسام عادل',
            'doctor_phone' => '01012349999',
            'primary_color' => '#1e3a8a',
            'slug' => 'dr-hossam-cardio',
            'status' => 'active',
        ]);

        $onlineBooking = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'Online booking', 'description' => 'Test booking feature', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $onlineBooking->id],
            ['is_enabled' => true, 'is_active' => true, 'price' => 0]
        );

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي الرئيسي',
            'phone' => '0225190000',
            'address' => 'شارع النصر، المعادي، القاهرة',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. حسام عادل',
            'phone' => '01012349999',
            'password' => bcrypt('Password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود صابر',
            'phone' => '01011112222',
            'gender' => 'male',
            'is_active' => true,
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سارة علي حسن',
            'phone' => '01033334444',
            'gender' => 'female',
            'is_active' => true,
        ]);

        $this->patient1Token = $this->patient1->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title'     => 'كشف عيادة',
            'price'     => 200.00,
            'is_active' => true,
        ]);

        // إضافة Schedule لكل أيام الأسبوع حتى تنجح validateSlotAvailability
        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($days as $day) {
            Schedule::create([
                'branch_id'       => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'day_of_week'     => $day,
                'start_time'      => '08:00:00',
                'end_time'        => '22:00:00',
                'slot_duration'   => 30,
                'is_active'       => true,
            ]);
        }
    }

    /**
     * 1. اختبار حجز كشف بنجاح وحفظه في قاعدة البيانات.
     */
    public function test_patient_can_book_appointment_successfully_and_persists_in_database(): void
    {
        $appointmentDate = Carbon::tomorrow()->format('Y-m-d');

        $payload = [
            'branch_id'    => $this->branch->id,
            'appointment_date' => $appointmentDate,
            'start_time'   => '10:30',
            'service_id'   => $this->service->id,
            'patient_name' => $this->patient1->name,
            'patient_phone' => $this->patient1->phone,
            'notes'        => 'فحص دوري واستشارة',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->withHeader('X-Clinic-ID', (string)$this->clinic->id)
            ->postJson('/api/v1/appointments', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'تم تأكيد حجز الموعد بنجاح دون أي تعارض.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'booking_code',
                'data' => [
                    'id',
                    'booking_code',
                    'appointment_date',
                    'start_time',
                    'status',
                    'branch_id',
                ]
            ]);

        $bookingCode = $response->json('booking_code');
        $this->assertStringStartsWith('APT-', $bookingCode);

        $this->assertDatabaseHas('appointments', [
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => $appointmentDate . ' 00:00:00',
            'start_time' => '10:30:00',
            'status' => 'confirmed',
        ]);
    }

    /**
     * 2. اختبار منع الحجز المزدوج في نفس التوقيت والفرع.
     */
    public function test_booking_prevents_double_booking_in_same_branch_and_time_slot(): void
    {
        $appointmentDate = Carbon::tomorrow()->format('Y-m-d');

        // الحجز الأول لمريض 1
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $appointmentDate,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);

        // محاولة الحجز الثاني لمريض 2 في نفس السلوت بالتمام
        $conflictPayload = [
            'branch_id'    => $this->branch->id,
            'appointment_date' => $appointmentDate,
            'start_time'   => '11:00',
            'service_id'   => $this->service->id,
            'patient_name' => $this->patient2->name,
            'patient_phone' => $this->patient2->phone,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient2Token)
            ->withHeader('X-Clinic-ID', (string)$this->clinic->id)
            ->postJson('/api/v1/appointments', $conflictPayload);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.',
            ]);

        // التأكد من وجود موعد واحد فقط في قاعدة البيانات لهذا السلوت
        $appointmentsCount = Appointment::where('branch_id', $this->branch->id)
            ->whereDate('appointment_date', $appointmentDate)
            ->where('start_time', '11:00:00')
            ->count();

        $this->assertEquals(1, $appointmentsCount);
    }

    /**
     * 3. اختبار استعراض مواعيد المريض المسجل فقط دون كشف مواعيد مرضى آخرين (Data Isolation).
     */
    public function test_patient_can_only_view_their_own_appointments_data_isolation(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $yesterday = Carbon::yesterday()->format('Y-m-d');

        // مواعيد المريض 1 (موعد قادم وموعد سابق)
        $apt1Patient1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $apt2Patient1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $yesterday,
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'completed',
        ]);

        // موعد المريض 2 (لا يجب أن يراه المريض 1 إطلاقاً)
        $aptPatient2 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'confirmed',
        ]);

        // طلب المريض 1
        $responsePatient1 = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->withHeader('X-Clinic-ID', (string)$this->clinic->id)
            ->getJson('/api/v1/patient/appointments');

        $responsePatient1->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'counts' => [
                        'upcoming' => 1,
                        'past' => 1,
                        'cancelled' => 0,
                    ]
                ]
            ]);

        $patient1Data = $responsePatient1->json('data');

        // التأكد من رؤية مواعيده فقط
        $upcomingIds = array_column($patient1Data['upcoming'], 'id');
        $pastIds = array_column($patient1Data['past'], 'id');

        $this->assertContains($apt1Patient1->id, $upcomingIds);
        $this->assertContains($apt2Patient1->id, $pastIds);

        // التأكد التام من عزل البيانات: موعد المريض 2 غير موجود
        $this->assertNotContains($aptPatient2->id, $upcomingIds);
        $this->assertNotContains($aptPatient2->id, $pastIds);

        // إعادة تعيين الجارد حتى لا يحتفظ التيست بتوكن المريض الأول
        app('auth')->forgetGuards();

        // طلب المريض 2: يرى موعده هو فقط
        $responsePatient2 = $this->withHeader('Authorization', 'Bearer ' . $this->patient2Token)
            ->withHeader('X-Clinic-ID', (string)$this->clinic->id)
            ->getJson('/api/v1/patient/appointments');

        $responsePatient2->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'counts' => [
                        'upcoming' => 1,
                        'past' => 0,
                        'cancelled' => 0,
                    ]
                ]
            ]);

        $patient2UpcomingIds = array_column($responsePatient2->json('data.upcoming'), 'id');
        $this->assertContains($aptPatient2->id, $patient2UpcomingIds);
        $this->assertNotContains($apt1Patient1->id, $patient2UpcomingIds);
    }

    /**
     * 4. اختبار إلغاء الموعد وتحديث حالته إلى cancelled.
     */
    public function test_patient_can_cancel_appointment_and_status_updates_to_cancelled(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
        ]);

        $cancelPayload = [
            'reason' => 'ظرف طارئ مفاجئ يمنع الحضور',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->withHeader('X-Clinic-ID', (string)$this->clinic->id)
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", $cancelPayload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم إلغاء الموعد بنجاح.',
            ]);

        // التحقق من تحديث الحالة في قاعدة البيانات
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'cancelled',
            'rejection_reason' => 'ظرف طارئ مفاجئ يمنع الحضور',
        ]);

        // التأكد من إمكانية حجز نفس السلوت بعد إلغائه دون أي تعارض
        $rebookPayload = [
            'branch_id'    => $this->branch->id,
            'appointment_date' => $tomorrow,
            'start_time'   => '16:00',
            'service_id'   => $this->service->id,
            'patient_name' => $this->patient2->name,
            'patient_phone' => $this->patient2->phone,
        ];

        $rebookResponse = $this->withHeader('Authorization', 'Bearer ' . $this->patient2Token)
            ->withHeader('X-Clinic-ID', (string)$this->clinic->id)
            ->postJson('/api/v1/appointments', $rebookPayload);

        $rebookResponse->assertStatus(201);
    }
}

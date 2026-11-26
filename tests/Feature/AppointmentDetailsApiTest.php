<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentDetailsApiTest extends TestCase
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

    protected string $doctorToken;

    protected Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'أمراض القلب والقسطرة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مركز النخبة للقلب',
            'doctor_name' => 'د. حسام عادل',
            'doctor_phone' => '01012349999',
            'doctor_email' => 'dr.hossam@alshifa.com',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-nokhba-heart',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي الرئيسي',
            'phone' => '0225178899',
            'address' => 'شارع النصر، المعادي، القاهرة',
            'google_maps_url' => 'https://maps.google.com/?q=Maadi',
            'latitude' => 29.9602,
            'longitude' => 31.2569,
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
            'title' => 'استشاري أول قلب وقسطرة',
            'specialty' => 'قسطرة القلب والشرايين التاجية',
            'experience_years' => 15,
            'bio' => 'استشاري أمراض القلب والقسطرة التداخلية بالقصر العيني.',
            'phone' => '01012349999',
            'password' => bcrypt('Password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'عيادة القلب التخصصية',
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'category_id' => $category->id,
            'title' => 'كشف استشاري قلب وموجات صوتية',
            'price' => 500.00,
            'estimated_duration' => '30 دقيقة',
            'description' => 'فحص شامل للقلب مع تقرير تخطيط كهربائي ورسم قلب وموجات صوتية.',
            'instructions' => 'يرجى الحضور قبل الموعد بـ 15 دقيقة وإحضار أي تقارير سابقة.',
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود مصطفى',
            'phone' => '01122334455',
            'gender' => 'male',
            'age' => 38,
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سارة حسن يوسف',
            'phone' => '01233445566',
            'gender' => 'female',
            'age' => 29,
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient1Token = $this->patient1->createToken('token', ['guard:patient', 'clinic:'.$this->clinic->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('token', ['guard:patient', 'clinic:'.$this->clinic->id])->plainTextToken;
        $this->doctorToken = $this->doctor->createToken('token', ['guard:staff', 'clinic:'.$this->clinic->id])->plainTextToken;

        $this->appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'paid_amount' => 0.00,
            'remaining_amount' => 500.00,
            'notes' => 'يعاني المريض من خفقان سريع متكرر.',
        ]);
    }

    public function test_patient_can_view_appointment_details_with_all_fields(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->getJson("/api/v1/appointments/{$this->appointment->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status_code' => 200,
                'data' => [
                    'id' => $this->appointment->id,
                    'booking_code' => $this->appointment->booking_code,
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد ومعتمد',
                    'date' => Carbon::tomorrow()->toDateString(),
                    'time_display' => '04:00 م',
                    'service' => [
                        'title' => 'كشف استشاري قلب وموجات صوتية',
                        'price' => 500,
                        'category_name' => 'عيادة القلب التخصصية',
                    ],
                    'doctor' => [
                        'name' => 'د. حسام عادل',
                        'title' => 'استشاري أول قلب وقسطرة',
                    ],
                    'patient' => [
                        'name' => 'أحمد محمود مصطفى',
                        'phone' => '01122334455',
                        'gender_label' => 'ذكر',
                    ],
                    'branch' => [
                        'name' => 'فرع المعادي الرئيسي',
                        'address' => 'شارع النصر، المعادي، القاهرة',
                    ],
                    'clinic' => [
                        'name' => 'مركز النخبة للقلب',
                    ],
                    'payment' => [
                        'method' => 'cash',
                        'method_label' => 'الدفع نقداً في مقر العيادة',
                        'status' => 'unpaid',
                        'status_label' => 'غير مدفوع',
                        'total_price' => 500,
                        'paid_amount' => 0,
                        'remaining_amount' => 500,
                    ],
                ],
            ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data['qr_code_url']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $data['qr_code_url']);
        $svg = base64_decode(substr($data['qr_code_url'], strlen('data:image/svg+xml;base64,')), true);
        $this->assertIsString($svg);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertNotEmpty($data['instructions']);
        $this->assertArrayHasKey('actions', $data);
        $this->assertArrayHasKey('can_cancel', $data['actions']);
        $this->assertArrayHasKey('can_reschedule', $data['actions']);
        $this->assertArrayHasKey('can_pay', $data['actions']);
    }

    public function test_doctor_can_view_clinic_appointment_details(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->doctorToken)
            ->getJson("/api/v1/appointments/{$this->appointment->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $this->appointment->id,
                    'patient_name' => 'أحمد محمود مصطفى',
                    'doctor_name' => 'د. حسام عادل',
                ],
            ]);
    }

    public function test_staff_can_view_via_staff_endpoint(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->doctorToken)
            ->getJson("/api/v1/staff/appointments/{$this->appointment->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $this->appointment->id,
                ],
            ]);
    }

    public function test_another_patient_cannot_view_others_appointment(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->getJson("/api/v1/appointments/{$this->appointment->id}");

        $response->assertStatus(403);
    }

    public function test_non_existing_appointment_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->getJson('/api/v1/appointments/999999');

        $response->assertStatus(404);
    }
}

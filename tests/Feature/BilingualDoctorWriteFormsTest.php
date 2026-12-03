<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Admin\ClinicFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicApp;
use Tests\TestCase;

class BilingualDoctorWriteFormsTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private ClinicStaff $doctor;

    private Branch $branch;

    private Role $managerRole;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->clinic = Clinic::create([
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01091110001',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->managerRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مدير العيادة',
            'is_default' => false,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. اختبار',
            'phone' => '01091110001',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'القاهرة',
            'status' => 'active',
        ]);

        ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'عيادة الاختبار',
            'primary_color' => '#0284c7',
            'secondary_color' => '#0d9488',
            'store_description' => 'وصف عربي',
            'store_keywords' => 'كلمات عربية',
        ]);

        Permission::create([
            'key' => 'manage_services',
            'name' => 'إدارة الخدمات',
            'is_active' => true,
        ]);
        Permission::create([
            'key' => 'manage_branch_schedule',
            'name' => 'إدارة الفروع والجداول',
            'is_active' => true,
        ]);

        $this->token = $this->doctor->createToken('doctor-write-forms', [
            'guard:clinic_staff',
            'clinic:'.$this->clinic->id,
        ])->plainTextToken;
    }

    public function test_clinic_profile_web_and_api_persist_english_fields_non_destructively(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/clinic-profile', [
                'name' => 'عيادة عربية',
                'name_en' => '  English Clinic  ',
                'doctor_name' => 'د. عربي',
                'doctor_name_en' => 'Dr. English',
                'description' => 'وصف عربي',
                'description_en' => 'English description',
                'address' => 'عنوان عربي',
                'address_en' => 'English address',
                'primary_color' => '#0284c7',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clinics', [
            'id' => $this->clinic->id,
            'name_en' => 'English Clinic',
            'doctor_name_en' => 'Dr. English',
            'description_en' => 'English description',
        ]);
        $this->assertDatabaseHas('branches', [
            'id' => $this->branch->id,
            'address_en' => 'English address',
        ]);

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/clinic/profile', [
                'name' => 'عيادة عربية',
                'primary_color' => '#0284c7',
                'name_en' => 'Module API Clinic',
            ])
            ->assertOk()
            ->assertJsonPath('data.clinic.name_en', 'Module API Clinic');

        // Arabic-only update must not clear the saved English value.
        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/clinic/profile', [
                'name' => 'عيادة عربية محدثة',
                'primary_color' => '#0284c7',
            ])
            ->assertOk();

        $this->assertDatabaseHas('clinics', [
            'id' => $this->clinic->id,
            'name_en' => 'Module API Clinic',
            'description_en' => 'English description',
        ]);
    }

    public function test_branding_web_persists_english_app_fields_non_destructively(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->postJson('/mobile/doctor-admin/branding', [
                'clinic_name' => 'عيادة الاختبار',
                'primary_color' => '#0284c7',
                'app_name_en' => '  Clinic App  ',
                'store_description_en' => 'Store description',
                'store_keywords_en' => 'clinic, care',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('clinic_apps', [
            'clinic_id' => $this->clinic->id,
            'app_name_en' => 'Clinic App',
            'store_description_en' => 'Store description',
            'store_keywords_en' => 'clinic, care',
        ]);

        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->postJson('/mobile/doctor-admin/branding', [
                'clinic_name' => 'عيادة محدثة',
                'primary_color' => '#0284c7',
            ])
            ->assertOk();

        $this->assertDatabaseHas('clinic_apps', [
            'clinic_id' => $this->clinic->id,
            'app_name_en' => 'Clinic App',
        ]);
    }

    public function test_policy_api_persists_english_fields_and_preserves_them_on_arabic_update(): void
    {
        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/clinic/terms', [
                'title' => 'الشروط والأحكام',
                'title_en' => 'Terms and Conditions',
                'content' => 'المحتوى العربي',
                'content_en' => 'English content',
            ])
            ->assertOk()
            ->assertJsonPath('data.title_en', 'Terms and Conditions');

        $this->assertDatabaseHas('clinic_policies', [
            'clinic_id' => $this->clinic->id,
            'type' => 'terms',
            'title_en' => 'Terms and Conditions',
            'content_en' => 'English content',
        ]);

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/clinic/terms', [
                'title' => 'شروط محدثة',
                'content' => 'محتوى عربي محدث',
            ])
            ->assertOk();

        $this->assertDatabaseHas('clinic_policies', [
            'clinic_id' => $this->clinic->id,
            'type' => 'terms',
            'title_en' => 'Terms and Conditions',
            'content_en' => 'English content',
        ]);
    }

    public function test_branch_api_persists_english_fields(): void
    {
        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/branches', [
                'name' => 'فرع جديد',
                'name_en' => 'New Branch',
                'address' => 'عنوان جديد',
                'address_en' => 'New address',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name_en', 'New Branch');

        $this->assertDatabaseHas('branches', [
            'clinic_id' => $this->clinic->id,
            'name_en' => 'New Branch',
            'address_en' => 'New address',
        ]);
    }

    public function test_staff_and_role_apis_persist_english_fields_non_destructively(): void
    {
        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'دور عربي',
                'name_en' => 'English Role',
                'permissions' => ['manage_services'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name_en', 'English Role');

        $role = Role::where('clinic_id', $this->clinic->id)->where('name', 'دور عربي')->firstOrFail();

        $this->withHeaders($this->apiHeaders())
            ->putJson('/api/v1/doctor/roles/'.$role->id, [
                'name' => 'دور عربي محدث',
                'permissions' => ['manage_services'],
            ])
            ->assertOk();

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name_en' => 'English Role',
        ]);

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/doctor/staff', [
                'role_id' => $this->managerRole->id,
                'staff_type' => 'secretary',
                'name' => 'موظف عربي',
                'name_en' => ' English Staff ',
                'title_en' => 'Receptionist',
                'specialty_en' => 'Front desk',
                'bio_en' => 'Staff bio',
                'phone' => '01091110002',
                'password' => 'password123',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name_en', 'English Staff');

        $staff = ClinicStaff::where('clinic_id', $this->clinic->id)->where('phone', '01091110002')->firstOrFail();

        $this->withHeaders($this->apiHeaders())
            ->putJson('/api/v1/doctor/staff/'.$staff->id, [
                'name' => 'موظف عربي محدث',
                'phone' => '01091110002',
                'staff_type' => 'secretary',
                'role_id' => $this->managerRole->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('clinic_staff', [
            'id' => $staff->id,
            'name_en' => 'English Staff',
            'title_en' => 'Receptionist',
            'specialty_en' => 'Front desk',
            'bio_en' => 'Staff bio',
        ]);
    }

    public function test_web_staff_and_role_endpoints_persist_english_fields(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/roles', [
                'name' => 'دور ويب',
                'name_en' => 'Web Role',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('roles', [
            'clinic_id' => $this->clinic->id,
            'name' => 'دور ويب',
            'name_en' => 'Web Role',
        ]);

        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/staff', [
                'role_id' => $this->managerRole->id,
                'staff_type' => 'nurse',
                'name' => 'موظف ويب',
                'name_en' => 'Web Staff',
                'phone' => '01091110003',
                'password' => 'password123',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clinic_staff', [
            'clinic_id' => $this->clinic->id,
            'name' => 'موظف ويب',
            'name_en' => 'Web Staff',
        ]);
    }

    public function test_services_and_categories_persist_english_fields_non_destructively(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/services', [
                'title' => 'خدمة عربية',
                'title_en' => 'English Service',
                'price' => 250,
                'estimated_duration' => '30 دقيقة',
                'estimated_duration_en' => '30 minutes',
                'description' => 'وصف عربي',
                'description_en' => 'English description',
                'instructions' => 'تعليمات عربية',
                'instructions_en' => 'English instructions',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $service = \App\Models\Service::where('clinic_id', $this->clinic->id)->where('title', 'خدمة عربية')->firstOrFail();

        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->put('/mobile/doctor-admin/services/'.$service->id, [
                'title' => 'خدمة عربية محدثة',
                'price' => 300,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'title_en' => 'English Service',
            'estimated_duration_en' => '30 minutes',
            'description_en' => 'English description',
            'instructions_en' => 'English instructions',
        ]);

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/categories', [
                'name' => 'تصنيف عربي',
                'name_en' => 'English Category',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name_en', 'English Category');

        $category = \App\Models\Category::where('clinic_id', $this->clinic->id)->where('name', 'تصنيف عربي')->firstOrFail();

        $this->withHeaders($this->apiHeaders())
            ->putJson('/api/v1/categories/'.$category->id, [
                'name' => 'تصنيف عربي محدث',
            ])
            ->assertOk();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name_en' => 'English Category',
        ]);

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/services', [
                'title' => 'خدمة API',
                'title_en' => 'API Service',
                'price' => 400,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title_en', 'API Service');
    }

    public function test_certificate_award_and_credentials_persist_english_fields(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/doctor-certificates/credentials', [
                'title' => 'استشاري',
                'title_en' => 'Consultant',
                'specialty' => 'باطنة',
                'specialty_en' => 'Internal Medicine',
                'featured_certificate' => 'زمالة',
                'featured_certificate_en' => 'Fellowship',
                'bio' => 'نبذة',
                'bio_en' => 'Short bio',
                'memberships' => 'عضويات',
                'memberships_en' => 'Memberships',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clinic_staff', [
            'id' => $this->doctor->id,
            'title_en' => 'Consultant',
            'specialty_en' => 'Internal Medicine',
            'featured_certificate_en' => 'Fellowship',
            'bio_en' => 'Short bio',
            'memberships_en' => 'Memberships',
        ]);

        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/doctor-certificates', [
                'name' => 'شهادة عربية',
                'name_en' => 'English Certificate',
                'institution' => 'جهة عربية',
                'institution_en' => 'English Institution',
                'year' => 2020,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('doctor_certificates', [
            'clinic_id' => $this->clinic->id,
            'name_en' => 'English Certificate',
            'institution_en' => 'English Institution',
        ]);

        $this->actingAs($this->doctor, 'staff')
            ->withSession($this->doctorSession())
            ->post('/mobile/doctor-admin/doctor-awards', [
                'title' => 'جائزة عربية',
                'title_en' => 'English Award',
                'organization' => 'جهة عربية',
                'organization_en' => 'English Organization',
                'year' => 2021,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('doctor_awards', [
            'clinic_id' => $this->clinic->id,
            'title_en' => 'English Award',
            'organization_en' => 'English Organization',
        ]);
    }

    public function test_appointment_settings_api_persists_english_fields_non_destructively(): void
    {
        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/appointment-settings', [
                'preparation_instructions' => ['title' => 'تحضير عربي'],
                'preparation_instructions_en' => ['title' => 'English preparation'],
                'vacation_message' => 'رسالة عربية',
                'vacation_message_en' => 'English vacation',
            ])
            ->assertOk()
            ->assertJsonPath('data.preparation_instructions_en.title', 'English preparation')
            ->assertJsonPath('data.vacation_message_en', 'English vacation');

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/appointment-settings', [
                'preparation_instructions' => ['title' => 'تحضير محدث'],
                'vacation_message' => 'رسالة محدثة',
            ])
            ->assertOk();

        $this->assertDatabaseHas('clinic_appointment_settings', [
            'clinic_id' => $this->clinic->id,
            'vacation_message_en' => 'English vacation',
        ]);

        $setting = \App\Models\ClinicAppointmentSetting::where('clinic_id', $this->clinic->id)->firstOrFail();
        $this->assertSame('English preparation', $setting->preparation_instructions_en['title'] ?? null);
    }

    public function test_schedule_exception_api_persists_reason_en_non_destructively(): void
    {
        $date = now()->addDay()->toDateString();

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/schedules/exceptions', [
                'branch_id' => $this->branch->id,
                'date' => $date,
                'is_closed' => true,
                'reason' => 'إجازة',
                'reason_en' => 'Holiday',
            ])
            ->assertOk()
            ->assertJsonPath('data.reason_en', 'Holiday');

        $this->withHeaders($this->apiHeaders())
            ->postJson('/api/v1/schedules/exceptions', [
                'branch_id' => $this->branch->id,
                'date' => $date,
                'is_closed' => true,
                'reason' => 'إجازة محدثة',
            ])
            ->assertOk();

        $exception = \Modules\Appointment\Models\ScheduleException::where('branch_id', $this->branch->id)
            ->whereDate('date', $date)
            ->firstOrFail();

        $this->assertSame('Holiday', $exception->reason_en);
        $this->assertSame('إجازة محدثة', $exception->reason);
        $this->assertSame(1, \Modules\Appointment\Models\ScheduleException::where('branch_id', $this->branch->id)->whereDate('date', $date)->count());
    }

    public function test_doctor_admin_views_hide_english_inputs_when_bilingual_disabled(): void
    {
        $this->setBilingualContent(false);

        foreach ($this->doctorAdminBilingualViews() as $path => $englishFields) {
            $response = $this->actingAs($this->doctor, 'staff')
                ->withSession($this->doctorSession())
                ->get($path);

            $response->assertOk();

            foreach ($englishFields as $field) {
                $response->assertDontSee('name="'.$field.'"', false);
            }
        }
    }

    public function test_doctor_admin_views_reveal_english_inputs_when_bilingual_enabled(): void
    {
        $this->setBilingualContent(true);

        foreach ($this->doctorAdminBilingualViews() as $path => $englishFields) {
            $response = $this->actingAs($this->doctor, 'staff')
                ->withSession($this->doctorSession())
                ->get($path);

            $response->assertOk();

            foreach ($englishFields as $field) {
                $response->assertSee('name="'.$field.'"', false);
            }

            $response->assertSee('dir="ltr"', false);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function doctorAdminBilingualViews(): array
    {
        return [
            '/mobile/doctor-admin/clinic-profile' => ['name_en', 'doctor_name_en', 'description_en', 'address_en'],
            '/mobile/doctor-admin/branding' => ['tagline_en', 'app_name_en', 'store_description_en', 'store_keywords_en'],
            '/mobile/doctor-admin/staff' => ['name_en', 'title_en', 'specialty_en', 'bio_en'],
            '/mobile/doctor-admin/roles' => ['name_en'],
            '/mobile/doctor-admin/doctor-certificates' => ['title_en', 'specialty_en', 'featured_certificate_en', 'memberships_en', 'bio_en', 'institution_en', 'organization_en'],
            '/mobile/doctor-admin/schedules' => ['name_en', 'address_en', 'reason_en'],
            '/mobile/doctor-admin/services-pricing' => ['title_en', 'estimated_duration_en', 'description_en', 'instructions_en'],
            '/mobile/doctor-admin/service-categories' => ['name_en'],
        ];
    }

    private function setBilingualContent(bool $enabled): void
    {
        DB::table('clinic_settings')->updateOrInsert(
            [
                'clinic_id' => $this->clinic->id,
                'key' => ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
            ],
            [
                'value' => $enabled ? '1' : '0',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        ClinicFeatureService::forgetClinicCaches($this->clinic->id, $this->clinic->slug);
        Cache::flush();
    }

    private function doctorSession(): array
    {
        return [
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ];
    }

    private function apiHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$this->token,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ];
    }
}

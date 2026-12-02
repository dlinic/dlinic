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
use Tests\TestCase;

class BilingualContentToggleTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Clinic $otherClinic;

    private ClinicStaff $doctor;

    private ClinicStaff $unauthorizedStaff;

    private string $doctorToken;

    private string $unauthorizedToken;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->clinic = Clinic::create([
            'name' => 'عيادة الاختبار ثنائية اللغة',
            'doctor_name' => 'د. أحمد الاختبار',
            'doctor_phone' => '01090000001',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $this->otherClinic = Clinic::create([
            'name' => 'عيادة أخرى',
            'doctor_name' => 'د. طارق الآخر',
            'doctor_phone' => '01090000002',
            'primary_color' => '#0d9488',
            'status' => 'active',
        ]);

        $manageSettings = Permission::create([
            'key' => 'manage_clinic_settings',
            'name' => 'إدارة إعدادات العيادة',
            'is_active' => true,
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $managerRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مدير العيادة',
            'is_default' => false,
        ]);
        $managerRole->permissions()->attach($manageSettings->id);

        $nurseRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'تمريض',
            'is_default' => false,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. أحمد الاختبار',
            'title' => 'استشاري',
            'phone' => '01090000001',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $nurseRole->id,
            'staff_type' => 'nurse',
            'name' => 'ممرضة بدون صلاحية',
            'phone' => '01090000003',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->doctorToken = $this->doctor->createToken('doctor-test', [
            'guard:clinic_staff',
            'clinic:'.$this->clinic->id,
        ])->plainTextToken;

        $this->unauthorizedToken = $this->unauthorizedStaff->createToken('nurse-test', [
            'guard:clinic_staff',
            'clinic:'.$this->clinic->id,
        ])->plainTextToken;
    }

    public function test_default_settings_hide_english_vacation_message_and_platform_indicator(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/settings');

        $response->assertOk();
        $response->assertSee('id="clinic-bilingual-content-card"', false);
        $response->assertSee('name="bilingual_content_enabled" value="0"', false);
        $response->assertDontSee('doctor-vacation-message-en', false);
        $response->assertDontSee('bilingual-content-platform-notice', false);

        $this->assertFalse(app(ClinicFeatureService::class)->isBilingualContentEnabled($this->clinic));
    }

    public function test_authorized_doctor_can_enable_bilingual_content_and_view_english_inputs(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post('/mobile/doctor-admin/settings', [
                'bilingual_content_enabled' => '1',
                'vacation_message' => 'العيادة في إجازة مؤقتة.',
                'vacation_message_en' => 'The clinic is temporarily closed.',
            ]);

        $response->assertRedirect(route('mobile.doctor-admin.settings'));

        $this->assertDatabaseHas('clinic_settings', [
            'clinic_id' => $this->clinic->id,
            'key' => ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
            'value' => '1',
        ]);
        $this->assertTrue(app(ClinicFeatureService::class)->isBilingualContentEnabled($this->clinic));

        $view = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/settings');

        $view->assertOk();
        $view->assertSee('doctor-vacation-message-en', false);
        $view->assertSee('name="vacation_message_en"', false);
        $view->assertSee('bilingual-content-platform-notice', false);

        $component = $this->blade('<x-mobile.localized-input name="title" label="العنوان" :bilingual="true" />');
        $this->assertStringContainsString('name="title_en"', (string) $component);
        $this->assertStringContainsString('dir="ltr"', (string) $component);

        $arabicOnly = $this->blade('<x-mobile.localized-input name="title" label="العنوان" :bilingual="false" />');
        $this->assertStringNotContainsString('name="title_en"', (string) $arabicOnly);
    }

    public function test_unauthorized_staff_receives_403_and_cross_clinic_writes_are_rejected(): void
    {
        $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$this->unauthorizedToken,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->getJson('/api/v1/doctor/settings')->assertStatus(403);

        $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post('/mobile/doctor-admin/settings', [
                'clinic_id' => $this->otherClinic->id,
                'bilingual_content_enabled' => '1',
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('clinic_settings', [
            'clinic_id' => $this->otherClinic->id,
            'key' => ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
        ]);
    }

    public function test_write_frozen_clinic_rejects_settings_update_with_423(): void
    {
        $this->clinic->forceFill(['write_frozen_at' => now()])->save();

        $this->actingAs($this->doctor, 'staff')
            ->withHeaders(['X-Clinic-ID' => (string) $this->clinic->id])
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post('/mobile/doctor-admin/settings', [
                'bilingual_content_enabled' => '1',
            ])
            ->assertStatus(503);
    }

    public function test_english_vacation_message_is_preserved_when_toggle_is_disabled(): void
    {
        $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post('/mobile/doctor-admin/settings', [
                'bilingual_content_enabled' => '1',
                'vacation_message' => 'رسالة الإجازة العربية الأولى',
                'vacation_message_en' => 'First English vacation message.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clinic_appointment_settings', [
            'clinic_id' => $this->clinic->id,
            'vacation_message_en' => 'First English vacation message.',
        ]);

        // Disabling the toggle must not clear the previously saved English value.
        $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->post('/mobile/doctor-admin/settings', [
                'bilingual_content_enabled' => '0',
                'vacation_message' => 'رسالة الإجازة العربية المحدثة',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('clinic_appointment_settings', [
            'clinic_id' => $this->clinic->id,
            'vacation_message' => 'رسالة الإجازة العربية المحدثة',
            'vacation_message_en' => 'First English vacation message.',
        ]);

        $this->assertDatabaseHas('clinic_settings', [
            'clinic_id' => $this->clinic->id,
            'key' => ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
            'value' => '0',
        ]);
        $this->assertFalse(app(ClinicFeatureService::class)->isBilingualContentEnabled($this->clinic));
    }

    public function test_doctor_settings_api_exposes_bilingual_flags_and_english_vacation_message(): void
    {
        DB::table('clinic_settings')->insert([
            'clinic_id' => $this->clinic->id,
            'key' => ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('clinic_appointment_settings')->insert([
            'clinic_id' => $this->clinic->id,
            'vacation_message' => 'رسالة عربية',
            'vacation_message_en' => 'English vacation message from API.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ClinicFeatureService::forgetClinicCaches($this->clinic->id, $this->clinic->slug);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$this->doctorToken,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->getJson('/api/v1/doctor/settings');

        $response->assertOk()
            ->assertJsonPath('data.settings.bilingual_content_enabled', true)
            ->assertJsonPath('data.settings.vacation_message_en', 'English vacation message from API.')
            ->assertJsonStructure([
                'data' => [
                    'settings' => [
                        'bilingual_content_enabled',
                        'vacation_message_en',
                        'auto_reply_text_en',
                    ],
                ],
            ]);
    }
}

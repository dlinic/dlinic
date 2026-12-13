<?php

namespace Tests\Feature;

use App\Services\Mobile\HomeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DlinicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_dedicated_home_uses_only_the_configured_clinic(): void
    {
        $specialty = \App\Models\Specialty::firstOrCreate(['name' => 'Dedicated Test'], ['is_active' => true]);
        $clinicA = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id, 'name' => 'Clinic A', 'doctor_name' => 'Doctor A',
            'doctor_phone' => '01010000001', 'primary_color' => '#2563eb', 'slug' => 'dedicated-a',
            'status' => 'active', 'app_type' => 'white_label',
        ]);
        $clinicB = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id, 'name' => 'Clinic B', 'doctor_name' => 'Doctor B',
            'doctor_phone' => '01010000002', 'primary_color' => '#2563eb', 'slug' => 'dedicated-b',
            'status' => 'active', 'app_type' => 'white_label',
        ]);
        config(['tenancy.mode' => 'dedicated', 'tenancy.dedicated_clinic_slug' => $clinicA->slug, 'clinicapps.app_mode' => 'white_label']);
        $request = \Illuminate\Http\Request::create('/mobile/home?clinic_id='.$clinicB->id, 'GET');
        $this->assertSame($clinicA->id, app(HomeService::class)->getHomeData($request)['clinic']->id);
        config(['tenancy.dedicated_clinic_slug' => 'missing-clinic']);
        $this->assertNull(app(HomeService::class)->getHomeData($request)['clinic']);
    }

    public function test_dlinic_gateway_redirects_to_home(): void
    {
        $response = $this->get('/dlinic');
        $response->assertRedirect(route('mobile.onboarding'));
    }

    public function test_legacy_dlinic_preview_routes_never_expose_static_mock_screens(): void
    {
        foreach (['/dlinic/home', '/dlinic/doctor-profile', '/dlinic/ui-kit'] as $uri) {
            $this->get($uri)->assertRedirect(route('mobile.onboarding'));
        }
    }

    public function test_legacy_mobile_home_remains_intact(): void
    {
        $specialty = \App\Models\Specialty::firstOrCreate(['name' => 'قلب'], ['is_active' => true]);
        $clinic = \App\Models\Clinic::firstOrCreate(['name' => 'عيادة د. أحمد خليل التخصصية'], [
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أحمد خليل',
            'doctor_phone' => '01000000000',
            'primary_color' => '#2563eb',
            'status' => 'active',
        ]);
        $response = $this->withSession(['active_clinic_id' => $clinic->id])->get('/mobile/home');
        $response->assertStatus(200);
    }

    public function test_workspace_banner_hides_clinic_count_until_a_backend_count_is_known(): void
    {
        $pending = view('components.mobile.gateway.welcome-banner', [
            'doctorsCount' => null,
        ])->render();
        $loaded = view('components.mobile.gateway.welcome-banner', [
            'doctorsCount' => 2,
        ])->render();

        $this->assertStringNotContainsString(__('mobile.workspaces.registered_count', ['count' => 0]), $pending);
        $this->assertStringContainsString(__('mobile.workspaces.registered_count', ['count' => 2]), $loaded);
    }

    public function test_platform_onboarding_uses_the_selected_locale_for_its_subtitle(): void
    {
        $previousLocale = app()->getLocale();
        app()->setLocale('en');

        try {
            $html = view('mobile.onboarding.welcome', ['clinic' => null])->render();
            $this->assertStringContainsString('Smart Healthcare Platform', $html);
            $this->assertStringNotContainsString('منظومة الرعاية الصحية الذكية', $html);
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    public function test_authenticated_patient_cannot_fall_back_to_an_unjoined_clinic_on_active_doctor_page(): void
    {
        $specialty = \App\Models\Specialty::create(['name' => 'الأطفال', 'is_active' => true]);
        $clinicA = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة المريض المرتبطة',
            'doctor_name' => 'د. مرتبط',
            'doctor_phone' => '01010000001',
            'primary_color' => '#2563eb',
            'slug' => 'patient-linked-clinic',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);
        $unjoinedClinic = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة غير مرتبطة',
            'doctor_name' => 'د. غير مرتبط',
            'doctor_phone' => '01010000002',
            'primary_color' => '#dc2626',
            'slug' => 'patient-unjoined-clinic',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);
        $globalProfile = \App\Models\PatientGlobalProfile::create([
            'phone' => '01019990000',
            'name' => 'مريض مرتبط',
            'password' => Hash::make('Password123!'),
        ]);
        $patient = \App\Models\Patient::create([
            'clinic_id' => $clinicA->id,
            'global_profile_id' => $globalProfile->id,
            'phone' => '01019990000',
            'name' => 'مريض مرتبط',
            'password' => $globalProfile->password,
        ]);

        $this->actingAs($patient, 'patient')
            ->get('/mobile/active-doctor?clinic_id='.$unjoinedClinic->id)
            ->assertRedirect(route('mobile.workspaces'));
    }

    public function test_authenticated_patient_active_doctor_page_uses_their_persisted_clinic_data(): void
    {
        $specialty = \App\Models\Specialty::create(['name' => 'الباطنة', 'is_active' => true]);
        $clinic = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة المريض الحالية',
            'doctor_name' => 'د. المريض الحالي',
            'doctor_phone' => '01010000003',
            'primary_color' => '#2563eb',
            'slug' => 'patient-current-clinic',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);
        $globalProfile = \App\Models\PatientGlobalProfile::create([
            'phone' => '01019990001',
            'name' => 'مريض حالي',
            'password' => Hash::make('Password123!'),
        ]);
        $patient = \App\Models\Patient::create([
            'clinic_id' => $clinic->id,
            'global_profile_id' => $globalProfile->id,
            'phone' => '01019990001',
            'name' => 'مريض حالي',
            'password' => $globalProfile->password,
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->get('/mobile/active-doctor?clinic_id='.$clinic->id);

        $response->assertOk();
        $this->assertSame('عيادة المريض الحالية', data_get($response->viewData('clinic'), 'name'));
        $this->assertSame('د. المريض الحالي', data_get($response->viewData('clinic'), 'doctor_name'));
    }

    public function test_active_doctor_page_does_not_invent_availability_or_specialty_for_local_patient(): void
    {
        $clinic = \App\Models\Clinic::create([
            'name' => 'عيادة بلا جدول مسجل',
            'doctor_name' => 'د. بلا جدول',
            'doctor_phone' => '01010000005',
            'primary_color' => '#2563eb',
            'slug' => 'clinic-without-schedule-metadata',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);
        $patient = \App\Models\Patient::create([
            'clinic_id' => $clinic->id,
            'phone' => '01019990005',
            'name' => 'مريض بلا جدول',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->actingAs($patient, 'patient')->get('/mobile/active-doctor');

        $response->assertOk();
        $this->assertNull(data_get($response->viewData('clinic'), 'is_available_today'));
        $response->assertSee(__('mobile.active_doctor.availability_unknown'));
        $response->assertSee(__('mobile.active_doctor.specialty_unavailable'));
        $response->assertDontSee('>متاح اليوم</span>', false);
    }

    public function test_home_reports_unavailable_data_separately_from_empty_records(): void
    {
        $specialty = \App\Models\Specialty::create(['name' => 'الأطفال', 'is_active' => true]);
        $clinic = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة بيانات غير مكتملة',
            'doctor_name' => 'د. بيانات',
            'doctor_phone' => '01010000004',
            'primary_color' => '#2563eb',
            'slug' => 'clinic-home-data-unavailable',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);
        $patient = \App\Models\Patient::create([
            'clinic_id' => $clinic->id,
            'phone' => '01019990004',
            'name' => 'مريض بيانات',
            'password' => Hash::make('Password123!'),
        ]);

        $this->actingAs($patient, 'patient');
        Schema::shouldReceive('hasTable')->andReturn(false);

        $data = app(HomeService::class)->getHomeData(
            \Illuminate\Http\Request::create('/mobile/home?clinic_id='.$clinic->id, 'GET')
        );

        $this->assertTrue($data['upcomingAppointmentUnavailable']);
        $this->assertTrue($data['branchesUnavailable']);
        $this->assertTrue($data['prescriptionCountUnavailable']);
        $this->assertTrue($data['labReportCountUnavailable']);
        $this->assertSame(0, $data['prescriptionCount']);
        $this->assertSame(0, $data['labReportCount']);
    }

    public function test_home_card_of_an_online_booking_has_no_branch_map_or_arrival_notes(): void
    {
        $specialty = \App\Models\Specialty::create(['name' => 'جلدية', 'is_active' => true]);
        $clinic = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة أونلاين',
            'doctor_name' => 'د. أونلاين',
            'doctor_phone' => '01010000005',
            'primary_color' => '#2563eb',
            'slug' => 'clinic-home-online-card',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);
        $branch = \App\Models\Branch::create([
            'clinic_id' => $clinic->id, 'name' => 'BRANCH-NAME', 'phone' => '0220000000',
            'address' => 'شارع', 'status' => 'active', 'latitude' => 30.1, 'longitude' => 31.2,
        ]);
        $patient = \App\Models\Patient::create([
            'clinic_id' => $clinic->id,
            'phone' => '01019990005',
            'name' => 'مريض أونلاين',
            'password' => Hash::make('Password123!'),
        ]);
        \App\Models\Appointment::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id, 'branch_id' => $branch->id, 'patient_id' => $patient->id,
            'appointment_date' => now()->addDay()->toDateString(), 'start_time' => '15:00:00', 'end_time' => '15:20:00',
            'status' => 'confirmed', 'consultation_type' => 'video_call', 'booking_code' => 'APT-ONLINE-1',
        ]);

        $this->actingAs($patient, 'patient');
        $card = app(HomeService::class)->getHomeData(
            \Illuminate\Http\Request::create('/mobile/home?clinic_id='.$clinic->id, 'GET')
        )['upcomingAppointment'];

        $this->assertTrue($card['isOnline']);
        $this->assertSame(__('mobile.home.online_place'), $card['branch']);
        $this->assertNull($card['mapHref']);
        $this->assertSame(__('mobile.booking.guidelines_card.online_room_opens'), $card['prep']);
        $this->assertSame(__('mobile.home.online_consultation'), $card['type']);
    }
}

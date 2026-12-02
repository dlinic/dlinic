<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;
use App\Http\Resources\Api\HealthCheckResource;
use App\Http\Resources\Mobile\MobileApiPayloadResource;
use App\Http\Resources\Mobile\MobileAuthSessionResource;
use App\Http\Resources\Mobile\MobileBookingCalendarResource;
use App\Http\Resources\Mobile\MobileLocaleResource;
use App\Http\Resources\Mobile\MobilePaymentConfirmationResource;
use App\Http\Resources\Mobile\MobilePaymobInitiationResource;
use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Resources\Json\JsonResource;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Role;
use Modules\Patient\Models\Patient;
use Modules\Payment\Http\Resources\DoctorPaymentGatewayResource;
use Modules\Payment\Http\Resources\PatientPaymentMethodsResource;
use Modules\Payment\Http\Resources\PaymentApiPayloadResource;
use Modules\Payment\Models\ClinicPaymentGateway;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use Tests\TestCase;

class MobileAndPaymentResourceContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_all_mobile_and_module_api_controllers_avoid_direct_raw_json_responses(): void
    {
        $pathsToScan = [
            base_path('routes/api.php'),
            base_path('routes/mobile.php'),
        ];

        foreach (glob(base_path('Modules/*/routes/api.php')) ?: [] as $routeFile) {
            $pathsToScan[] = $routeFile;
        }

        $directories = array_merge(
            [base_path('app/Http/Controllers/Mobile')],
            glob(base_path('Modules/*/app/Http/Controllers')) ?: []
        );

        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $path = $file->getPathname();
                if (str_contains($path, DIRECTORY_SEPARATOR.'Admin'.DIRECTORY_SEPARATOR)) {
                    continue;
                }
                $pathsToScan[] = $path;
            }
        }

        $violations = [];
        foreach ($pathsToScan as $filePath) {
            $contents = file_get_contents($filePath);
            if ($contents !== false && str_contains($contents, 'response()->json(')) {
                $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $filePath);
            }
        }

        $this->assertSame([], $violations, 'Found direct response()->json() usage instead of JsonResource: '.implode(', ', $violations));

        $reflection = new ReflectionClass(SerializesModuleApiPayload::class);
        $moduleMap = $reflection->getConstant('MODULE_API_RESOURCES');
        $this->assertArrayHasKey('Payment', $moduleMap);
        $this->assertSame(PaymentApiPayloadResource::class, $moduleMap['Payment']);

        foreach ([
            HealthCheckResource::class,
            MobileApiPayloadResource::class,
            MobileAuthSessionResource::class,
            MobileLocaleResource::class,
            MobileBookingCalendarResource::class,
            MobilePaymentConfirmationResource::class,
            MobilePaymobInitiationResource::class,
            PaymentApiPayloadResource::class,
            DoctorPaymentGatewayResource::class,
            PatientPaymentMethodsResource::class,
        ] as $resourceClass) {
            $this->assertTrue(is_subclass_of($resourceClass, JsonResource::class), "{$resourceClass} must extend JsonResource");
        }
    }

    public function test_health_payment_and_mobile_endpoints_serialize_expected_resource_contracts(): void
    {
        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $clinic = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. طارق حسن',
            'doctor_phone' => '01012340001',
            'name' => 'عيادة الشفاء',
            'primary_color' => '#0284c7',
            'app_type' => 'white_label',
            'status' => 'active',
        ]);
        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'القاهرة',
            'phone' => '01012340002',
            'is_active' => true,
        ]);
        $role = Role::create([
            'clinic_id' => $clinic->id,
            'name' => 'Doctor',
        ]);
        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'role_id' => $role->id,
            'name' => 'د. طارق حسن',
            'phone' => '01012340003',
            'staff_type' => 'doctor',
            'is_active' => true,
            'password' => bcrypt('Secret123!'),
        ]);
        ClinicPaymentGateway::create([
            'clinic_id' => $clinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => false,
            'currency' => 'EGP',
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'سامي علي',
            'phone' => '01012340004',
        ]);

        // 1. Core /api/health via HealthCheckResource
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonStructure(['status', 'timestamp'])
            ->assertJsonPath('status', 'healthy');

        // 2. Payment Methods Discovery via PatientPaymentMethodsResource & 404 via PaymentApiPayloadResource
        $this->getJson("/api/v1/clinics/{$clinic->id}/payment-methods")
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'clinic' => ['id', 'name', 'slug', 'online_payments_enabled'],
                'requires_approval',
                'deposit_policy' => ['required', 'type', 'amount', 'description'],
                'followup_policy' => ['window_days', 'fee', 'is_free', 'description'],
                'data',
                'estimation',
            ])
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $clinic->id);

        $this->getJson('/api/v1/payment-methods?clinic_id=999999')
            ->assertNotFound()
            ->assertJsonPath('success', false);

        // 3. Doctor Gateways via DoctorPaymentGatewayResource
        $doctorToken = $doctor->createToken('doctor-test', ['clinic:'.$clinic->id]);
        $this->withToken($doctorToken->plainTextToken)
            ->getJson('/api/v1/doctor/payment-gateways')
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'gateways' => [
                    ['id', 'gateway_name', 'is_active', 'is_configured', 'currency', 'publishable_key', 'enabled_methods', 'verified_methods', 'webhook_url'],
                ],
            ]);

        $bookingFeature = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::create([
            'clinic_id' => $clinic->id,
            'feature_id' => $bookingFeature->id,
            'price' => 0,
            'is_enabled' => true,
        ]);

        // 4. Mobile Calendar Days via MobileBookingCalendarResource
        $this->getJson("/mobile/booking/calendar-days?clinic_id={$clinic->id}&branch_id={$branch->id}")
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => ['booking_window_days', 'is_time_slot_enabled', 'days'],
            ])
            ->assertJsonPath('status', 'success');

        $this->getJson("/mobile/booking/calendar-days?clinic_id={$clinic->id}&branch_id=invalid")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        // 5. Legacy Auth /staff/me and /patient/me via AuthApiPayloadResource
        $this->actingAs($doctor, 'staff')
            ->getJson('/api/staff/me')
            ->assertOk()
            ->assertJsonStructure(['staff' => ['id', 'name']])
            ->assertJsonPath('staff.id', $doctor->id);

        $this->actingAs($patient, 'patient')
            ->getJson('/api/patient/me')
            ->assertOk()
            ->assertJsonStructure(['patient' => ['id', 'name']])
            ->assertJsonPath('patient.id', $patient->id);

        // 6. Mobile Device Token Store & Delete via MobileApiPayloadResource
        $this->actingAs($patient, 'patient')
            ->postJson('/mobile/device-token', [
                'device_token' => 'fcm-test-token-value',
                'platform' => 'android',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($patient, 'patient')
            ->deleteJson('/mobile/device-token', [
                'device_token' => 'fcm-test-token-value',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_mobile_auth_session_endpoint_serializes_via_resource_and_sets_cookie(): void
    {
        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $clinic = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. طارق حسن',
            'doctor_phone' => '01012340011',
            'name' => 'عيادة الأمل',
            'primary_color' => '#0284c7',
            'app_type' => 'white_label',
            'status' => 'active',
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'سامي علي',
            'phone' => '01012340012',
        ]);

        $patientToken = $patient->createToken('patient-test', ['clinic:'.$clinic->id]);

        $this->withToken($patientToken->plainTextToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $clinic->id,
                'user_type' => 'patient',
            ])
            ->assertOk()
            ->assertJsonStructure(['success', 'csrf_token'])
            ->assertJsonPath('success', true)
            ->assertPlainCookie('active_clinic_id', (string) $clinic->id);
    }

    public function test_api_resources_omit_unused_fields_and_avoid_raw_parent_to_array(): void
    {
        $resourceFiles = [];
        foreach ([base_path('app/Http/Resources'), base_path('Modules')] as $root) {
            if (! is_dir($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $path = $file->getPathname();
                if (str_contains(str_replace('\\', '/', $path), '/Http/Resources/')) {
                    $resourceFiles[] = $path;
                }
            }
        }

        $this->assertNotEmpty($resourceFiles);
        foreach ($resourceFiles as $path) {
            $content = (string) file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression(
                '/^\s*return\s+parent::toArray\s*\(/m',
                $content,
                "Resource {$path} must define explicit minimal keys instead of bare parent::toArray()."
            );
            $this->assertDoesNotMatchRegularExpression(
                "/['\"]updated_at['\"]\s*=>/",
                $content,
                "Resource {$path} must not serialize unused updated_at."
            );
        }

        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $specialty = Specialty::create(['name' => 'أطفال', 'is_active' => true]);
        $clinic = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. ريم نبيل',
            'doctor_phone' => '01012349900',
            'name' => 'عيادة النور',
            'primary_color' => '#0284c7',
            'app_type' => 'white_label',
            'status' => 'active',
            'app_store_status' => 'published',
            'google_play_status' => 'published',
        ]);
        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'المعادي',
            'phone' => '01012349901',
            'status' => 'active',
        ]);
        $doctorRole = Role::firstOrCreate(
            ['clinic_id' => $clinic->id, 'name' => 'doctor'],
            ['guard_name' => 'staff', 'permissions' => ['*']]
        );
        $staff = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. ريم نبيل',
            'phone' => '01012349902',
            'password' => bcrypt('Secret123'),
            'staff_type' => 'doctor',
            'is_active' => true,
            'last_login_at' => now(),
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'هدى سالم',
            'phone' => '01012349903',
            'phone_verified_at' => now(),
        ]);
        $banner = \Modules\Notification\Models\InAppBanner::create([
            'clinic_id' => $clinic->id,
            'title' => 'عرض الفحص الدوري',
            'subtitle' => 'خصم خاص',
            'link_type' => 'none',
            'background_color' => '#10b981',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $qa = \Modules\Patient\Models\QaQuestion::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'question' => 'ما هي أعراض نقص فيتامين د؟',
            'answer' => 'الإرهاق العام وآلام العظام.',
            'status' => 'answered',
            'is_published' => true,
            'moderation_reason' => 'reviewed',
        ]);

        $branchPayload = (new \Modules\Clinic\Http\Resources\BranchResource($branch))->resolve();
        $this->assertArrayNotHasKey('created_at', $branchPayload);
        $this->assertArrayNotHasKey('updated_at', $branchPayload);

        $staffPayload = (new \Modules\Clinic\Http\Resources\Auth\ClinicStaffResource($staff))->resolve();
        $this->assertArrayNotHasKey('last_login_at', $staffPayload);
        $this->assertArrayHasKey('created_at', $staffPayload);

        $profilePayload = (new \Modules\Clinic\Http\Resources\ClinicProfileResource($clinic))->resolve();
        $this->assertArrayNotHasKey('app_store_status', $profilePayload['clinic']);
        $this->assertArrayNotHasKey('google_play_status', $profilePayload['clinic']);

        $workspacePayload = (new \Modules\Clinic\Http\Resources\PatientWorkspaceResource($patient))->resolve();
        $this->assertArrayNotHasKey('joined_at', $workspacePayload);

        $legacyPatientPayload = (new \Modules\Auth\Http\Resources\LegacyPatientAuthResource($patient))->resolve();
        $this->assertArrayNotHasKey('phone_verified_at', $legacyPatientPayload);

        $patientPayload = (new \Modules\Patient\Http\Resources\ClinicPatientResource($patient))->resolve();
        $this->assertArrayNotHasKey('created_at', $patientPayload);

        $patientDetailPayload = (new \Modules\Patient\Http\Resources\ClinicPatientDetailResource(['patient' => $patient]))->resolve();
        $this->assertArrayNotHasKey('phone_verified_at', $patientDetailPayload['patient']);
        $this->assertArrayNotHasKey('created_at', $patientDetailPayload['patient']);

        $bannerPayload = (new \Modules\Notification\Http\Resources\MobileBannerResource($banner))->resolve();
        $this->assertArrayNotHasKey('created_at', $bannerPayload);
        $this->assertArrayNotHasKey('updated_at', $bannerPayload);
        $this->assertArrayNotHasKey('is_active', $bannerPayload);
        $this->assertSame('عرض الفحص الدوري', $bannerPayload['title']);

        $qaPayload = (new \Modules\Patient\Http\Resources\QaQuestionResource($qa))->resolve();
        $this->assertArrayNotHasKey('created_at', $qaPayload);
        $this->assertArrayNotHasKey('updated_at', $qaPayload);
        $this->assertArrayNotHasKey('moderation_reason', $qaPayload);
        $this->assertSame('ما هي أعراض نقص فيتامين د؟', $qaPayload['question']);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\BillingService;
use App\Services\Admin\BranchService;
use App\Services\Admin\ClinicService;
use App\Services\Admin\PlatformMonitorService;
use App\Services\Tenancy\TenantDatabaseMigrationService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Role;
use Modules\Clinic\Services\ClinicAppService;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\DoctorKycService;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Services\ContentModerationService;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Services\PlatformBroadcastService;
use Modules\Patient\Models\AccountDeletionRequest;
use Modules\Patient\Models\Patient;
use Modules\Patient\Services\AccountDeletionRequestService;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\Payment;
use Modules\VideoCall\Models\VideoCall;
use Modules\Auth\Services\Admin\MobileSessionService;
use Tests\TestCase;

class MultiDatabaseTenancyArchitectureTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $tempSqliteFiles = [];

    protected function tearDown(): void
    {
        config([
            'tenancy.simulate_multi_database_in_tests' => false,
            'tenancy.test_database_paths' => [],
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'sqlite',
            'database.connections.tenant.database' => ':memory:',
        ]);

        DB::setDefaultConnection('sqlite');

        foreach (['tenant', 'tenant_src', 'tenant_dst', 'isolated_mig_test'] as $conn) {
            DB::disconnect($conn);
            DB::purge($conn);
        }

        parent::tearDown();

        foreach ($this->tempSqliteFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function createTempSqliteFile(string $label): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "myclinic_{$label}_" . uniqid('', true) . '.sqlite';
        touch($path);
        $this->tempSqliteFiles[] = $path;

        return $path;
    }

    public function test_account_deletion_requests_migration_succeeds_without_central_users_table(): void
    {
        $dbPath = $this->createTempSqliteFile('isolated_tenant_mig');

        config([
            'database.connections.isolated_mig_test' => [
                'driver' => 'sqlite',
                'database' => $dbPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('isolated_mig_test');

        Schema::connection('isolated_mig_test')->create('patients', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable();
            $table->string('name');
        });

        $migration = require base_path('Modules/Patient/database/migrations/tenant/2026_11_11_000001_create_account_deletion_requests_table.php');

        $previousDefault = DB::getDefaultConnection();
        DB::setDefaultConnection('isolated_mig_test');
        try {
            $migration->up();
        } finally {
            DB::setDefaultConnection($previousDefault);
        }

        $this->assertTrue(Schema::connection('isolated_mig_test')->hasTable('account_deletion_requests'));
        $this->assertFalse(Schema::connection('isolated_mig_test')->hasTable('users'));

        $foreignKeys = Schema::connection('isolated_mig_test')->getForeignKeys('account_deletion_requests');
        $referencedTables = array_map(static fn (array $fk) => $fk['foreign_table'] ?? '', $foreignKeys);
        $this->assertNotContains('users', $referencedTables);

        DB::purge('isolated_mig_test');
    }

    public function test_tenant_manager_generates_isolated_database_names(): void
    {
        $tenantManager = app(TenantManager::class);
        $clinic = new Clinic([
            'name' => 'عيادة الشفاء',
            'slug' => 'shifa-clinic-99',
        ]);
        $clinic->id = 99;

        $dbName = $tenantManager->generateDatabaseNameForClinic($clinic);

        $this->assertStringStartsWith(config('tenancy.tenant_database_prefix', 'dlinic_clinic_'), $dbName);
        $this->assertNotEquals(config('tenancy.default_tenant_database', 'dlinic_app'), $dbName);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_]{1,64}$/', $dbName);
    }

    public function test_workspace_clinic_promotion_copies_all_data_preserving_ids_and_isolates_siblings(): void
    {
        $srcPath = $this->createTempSqliteFile('mig_src');
        $dstPath = $this->createTempSqliteFile('mig_dst');

        $sqliteTemplate = [
            'driver' => 'sqlite',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];

        config([
            'database.connections.tenant_src' => array_merge($sqliteTemplate, ['database' => $srcPath]),
            'database.connections.tenant_dst' => array_merge($sqliteTemplate, ['database' => $dstPath]),
        ]);
        DB::purge('tenant_src');
        DB::purge('tenant_dst');

        $tenantManager = app(TenantManager::class);
        foreach (['tenant_src', 'tenant_dst'] as $conn) {
            config(['database.connections.tenant' => config("database.connections.{$conn}")]);
            DB::purge('tenant');
            Artisan::call('migrate', [
                '--database' => $conn,
                '--path' => $tenantManager->getTenantMigrationPaths(),
                '--force' => true,
            ]);
        }

        $src = DB::connection('tenant_src');
        $dst = DB::connection('tenant_dst');

        $src->table('permissions')->insert([
            'id' => 10,
            'key' => 'manage_patients',
            'name' => 'Manage Patients',
            'is_active' => 1,
        ]);

        // Seed Clinic 1 (to be promoted) and Clinic 2 (must stay untouched in shared source)
        $src->table('roles')->insert([
            ['id' => 101, 'clinic_id' => 1, 'name' => 'Owner 1', 'is_default' => 1],
            ['id' => 201, 'clinic_id' => 2, 'name' => 'Owner 2', 'is_default' => 1],
        ]);
        $src->table('role_permission')->insert([
            ['role_id' => 101, 'permission_id' => 10],
            ['role_id' => 201, 'permission_id' => 10],
        ]);
        $src->table('branches')->insert([
            ['id' => 11, 'clinic_id' => 1, 'name' => 'Branch 1', 'address' => 'Address 1', 'status' => 'active'],
            ['id' => 21, 'clinic_id' => 2, 'name' => 'Branch 2', 'address' => 'Address 2', 'status' => 'active'],
        ]);
        $src->table('clinic_staff')->insert([
            ['id' => 31, 'clinic_id' => 1, 'role_id' => 101, 'staff_type' => 'doctor', 'name' => 'Dr. One', 'phone' => '01000000001', 'password' => 'hash', 'kyc_status' => 'pending', 'is_active' => 1],
            ['id' => 32, 'clinic_id' => 2, 'role_id' => 201, 'staff_type' => 'doctor', 'name' => 'Dr. Two', 'phone' => '01000000002', 'password' => 'hash', 'kyc_status' => 'pending', 'is_active' => 1],
        ]);
        $src->table('staff_branches')->insert([
            ['clinic_staff_id' => 31, 'branch_id' => 11],
            ['clinic_staff_id' => 32, 'branch_id' => 21],
        ]);
        $src->table('patients')->insert([
            ['id' => 41, 'clinic_id' => 1, 'name' => 'Patient One', 'phone' => '01200000001'],
            ['id' => 42, 'clinic_id' => 2, 'name' => 'Patient Two', 'phone' => '01200000002'],
        ]);
        $src->table('appointments')->insert([
            ['id' => 51, 'clinic_id' => 1, 'branch_id' => 11, 'patient_id' => 41, 'clinic_staff_id' => 31, 'appointment_date' => '2026-12-01', 'start_time' => '10:00:00', 'end_time' => '10:30:00', 'status' => 'confirmed'],
            ['id' => 52, 'clinic_id' => 2, 'branch_id' => 21, 'patient_id' => 42, 'clinic_staff_id' => 32, 'appointment_date' => '2026-12-01', 'start_time' => '11:00:00', 'end_time' => '11:30:00', 'status' => 'confirmed'],
        ]);
        $src->table('chat_conversations')->insert([
            ['id' => 61, 'clinic_id' => 1, 'patient_id' => 41, 'clinic_staff_id' => 31],
            ['id' => 62, 'clinic_id' => 2, 'patient_id' => 42, 'clinic_staff_id' => 32],
        ]);
        $src->table('chat_messages')->insert([
            ['id' => 71, 'chat_conversation_id' => 61, 'sender_type' => 'patient', 'sender_id' => 41, 'message' => 'Hello Clinic 1'],
            ['id' => 72, 'chat_conversation_id' => 62, 'sender_type' => 'patient', 'sender_id' => 42, 'message' => 'Hello Clinic 2'],
        ]);
        $src->table('personal_access_tokens')->insert([
            ['id' => 81, 'tokenable_type' => Patient::class, 'tokenable_id' => 41, 'name' => 'mobile', 'token' => hash('sha256', 'tok1'), 'abilities' => '["clinic:1"]'],
            ['id' => 82, 'tokenable_type' => Patient::class, 'tokenable_id' => 42, 'name' => 'mobile', 'token' => hash('sha256', 'tok2'), 'abilities' => '["clinic:2"]'],
        ]);
        $src->table('device_tokens')->insert([
            ['id' => 91, 'tokenable_type' => Patient::class, 'tokenable_id' => 41, 'token' => 'fcm_tok_1', 'platform' => 'android'],
            ['id' => 92, 'tokenable_type' => Patient::class, 'tokenable_id' => 42, 'token' => 'fcm_tok_2', 'platform' => 'ios'],
        ]);
        $src->table('account_deletion_requests')->insert([
            ['id' => 111, 'clinic_id' => 1, 'patient_id' => 41, 'patient_name' => 'Patient One', 'patient_phone' => '01200000001', 'status' => 'pending'],
            ['id' => 112, 'clinic_id' => 2, 'patient_id' => 42, 'patient_name' => 'Patient Two', 'patient_phone' => '01200000002', 'status' => 'pending'],
        ]);

        $migrationService = app(TenantDatabaseMigrationService::class);
        $migrationService->migrateClinicData(1, 'tenant_src', 'tenant_dst', deleteFromSource: true);

        // Verify Clinic 1 rows migrated to destination with identical primary keys
        $this->assertEquals(1, $dst->table('roles')->where('id', 101)->count());
        $this->assertEquals(1, $dst->table('role_permission')->where('role_id', 101)->where('permission_id', 10)->count());
        $this->assertEquals(1, $dst->table('branches')->where('id', 11)->count());
        $this->assertEquals(1, $dst->table('clinic_staff')->where('id', 31)->count());
        $this->assertEquals(1, $dst->table('staff_branches')->where('clinic_staff_id', 31)->count());
        $this->assertEquals(1, $dst->table('patients')->where('id', 41)->count());
        $this->assertEquals(1, $dst->table('appointments')->where('id', 51)->count());
        $this->assertEquals(1, $dst->table('chat_messages')->where('id', 71)->count());
        $this->assertEquals(1, $dst->table('personal_access_tokens')->where('id', 81)->count());
        $this->assertEquals(1, $dst->table('device_tokens')->where('id', 91)->count());
        $this->assertEquals(1, $dst->table('account_deletion_requests')->where('id', 111)->count());

        // Verify zero Clinic 2 rows leaked into destination
        $this->assertEquals(0, $dst->table('patients')->where('clinic_id', 2)->count());
        $this->assertEquals(0, $dst->table('chat_messages')->where('id', 72)->count());
        $this->assertEquals(0, $dst->table('personal_access_tokens')->where('id', 82)->count());

        // Verify Clinic 1 rows cleaned up from source while Clinic 2 remains 100% intact
        $this->assertEquals(0, $src->table('patients')->where('clinic_id', 1)->count());
        $this->assertEquals(0, $src->table('personal_access_tokens')->where('id', 81)->count());
        $this->assertEquals(1, $src->table('patients')->where('id', 42)->count());
        $this->assertEquals(1, $src->table('appointments')->where('id', 52)->count());
        $this->assertEquals(1, $src->table('chat_messages')->where('id', 72)->count());
        $this->assertEquals(1, $src->table('personal_access_tokens')->where('id', 82)->count());
    }

    public function test_super_admin_services_see_and_operate_across_isolated_white_label_databases(): void
    {
        $sharedDbPath = $this->createTempSqliteFile('shared_multi');
        $whiteLabelDbPath = $this->createTempSqliteFile('wl_multi');

        $sqliteTemplate = [
            'driver' => 'sqlite',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];

        config([
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'tenant',
            'database.connections.tenant' => array_merge($sqliteTemplate, ['database' => $sharedDbPath]),
            'tenancy.multi_database' => true,
            'tenancy.default_tenant_database' => 'dlinic_app',
            'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths' => [
                'dlinic_app' => $sharedDbPath,
                'dlinic_clinic_wl' => $whiteLabelDbPath,
            ],
        ]);
        DB::purge('tenant');

        // Migrate tenant schema onto both dlinic_app and dlinic_clinic_wl
        $tenantManager = app(TenantManager::class);
        foreach (['dlinic_app', 'dlinic_clinic_wl'] as $dbName) {
            $tenantManager->switchDatabase($dbName);
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => $tenantManager->getTenantMigrationPaths(),
                '--force' => true,
            ]);
        }
        $tenantManager->switchCentral();

        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $package = Package::create([
            'name' => 'باقة ذهبية',
            'price' => 500,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $workspaceClinic = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أحمد المشترك',
            'doctor_phone' => '01011112222',
            'name' => 'عيادة Workspace',
            'primary_color' => '#111111',
            'app_type' => 'workspace',
            'database_name' => null,
            'status' => 'active',
            'slug' => 'ws-clinic',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        $whiteLabelClinic = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. سارة المستقلة',
            'doctor_phone' => '01033334444',
            'name' => 'عيادة WhiteLabel',
            'primary_color' => '#222222',
            'app_type' => 'white_label',
            'database_name' => 'dlinic_clinic_wl',
            'status' => 'active',
            'slug' => 'wl-clinic',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        // Seed Workspace clinic data in dlinic_app
        $tenantManager->runInDatabase('dlinic_app', function () use ($workspaceClinic, $package): void {
            $role = Role::create(['clinic_id' => $workspaceClinic->id, 'name' => 'Owner', 'is_default' => true]);
            $branch = Branch::create(['clinic_id' => $workspaceClinic->id, 'name' => 'فرع مشترك', 'address' => 'عنوان مشترك', 'status' => 'active']);
            $doctor = ClinicStaff::create([
                'clinic_id' => $workspaceClinic->id,
                'role_id' => $role->id,
                'staff_type' => 'doctor',
                'name' => 'د. أحمد المشترك',
                'phone' => '01011112222',
                'password' => bcrypt('Secret123!'),
                'kyc_status' => 'approved',
                'is_active' => true,
            ]);
            $patient = Patient::create(['clinic_id' => $workspaceClinic->id, 'name' => 'مريض مشترك', 'phone' => '01211112222']);
            DB::connection('tenant')->table('personal_access_tokens')->insert([
                'id' => 1,
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'name' => 'mobile-ws',
                'token' => hash('sha256', 'ws-token'),
                'abilities' => '["clinic:' . $workspaceClinic->id . '"]',
                'last_used_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            VideoCall::create([
                'clinic_id' => $workspaceClinic->id,
                'clinic_staff_id' => $doctor->id,
                'patient_id' => $patient->id,
                'patient_name' => $patient->name,
                'room_id' => 'room-ws-1',
                'status' => 'ended',
                'started_at' => now()->subMinutes(20),
                'ended_at' => now()->subMinutes(10),
            ]);
            ClinicBilling::create([
                'clinic_id' => $workspaceClinic->id,
                'package_id' => $package->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 500,
                'billing_cycle' => 'monthly',
                'starts_at' => now()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'months_count' => 1,
                'gross_amount' => 500,
                'net_amount' => 500,
                'payment_status' => 'paid',
            ]);
        });

        // Seed White-label clinic data in dlinic_clinic_wl (intentionally using overlapping ID = 1!)
        $tenantManager->runInDatabase('dlinic_clinic_wl', function () use ($whiteLabelClinic, $package): void {
            $role = Role::create(['clinic_id' => $whiteLabelClinic->id, 'name' => 'Owner WL', 'is_default' => true]);
            $branch = Branch::create(['clinic_id' => $whiteLabelClinic->id, 'name' => 'فرع وايت ليبل المعزول', 'address' => 'عنوان معزول', 'status' => 'active']);
            $doctor = ClinicStaff::create([
                'clinic_id' => $whiteLabelClinic->id,
                'role_id' => $role->id,
                'staff_type' => 'doctor',
                'name' => 'د. سارة المستقلة',
                'phone' => '01033334444',
                'password' => bcrypt('Secret123!'),
                'kyc_status' => 'pending',
                'is_active' => false,
            ]);
            $patient = Patient::create(['clinic_id' => $whiteLabelClinic->id, 'name' => 'مريض وايت ليبل', 'phone' => '01233334444']);
            $this->assertSame(
                DB::connection('tenant')->getDatabaseName(),
                $patient->getConnection()->getDatabaseName(),
                'Patient connection DB mismatch'
            );
            $this->assertEquals(1, DB::connection('tenant')->table('patients')->where('id', $patient->id)->count(), 'Patient must exist on wl tenant connection. Existing IDs: ' . json_encode(DB::connection('tenant')->table('patients')->pluck('id')->all()));
            $appointment = \Modules\Appointment\Models\Appointment::create([
                'clinic_id' => $whiteLabelClinic->id,
                'branch_id' => $branch->id,
                'patient_id' => $patient->id,
                'clinic_staff_id' => $doctor->id,
                'appointment_date' => now()->addDay()->toDateString(),
                'start_time' => '12:00:00',
                'end_time' => '12:30:00',
                'status' => 'confirmed',
            ]);
            Payment::create([
                'clinic_id' => $whiteLabelClinic->id,
                'patient_id' => $patient->id,
                'appointment_id' => $appointment->id,
                'gateway_name' => 'paymob',
                'transaction_id' => 'TX-WL-999',
                'amount' => 350,
                'status' => 'paid',
            ]);
            ClinicBilling::create([
                'clinic_id' => $whiteLabelClinic->id,
                'package_id' => $package->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 900,
                'billing_cycle' => 'monthly',
                'starts_at' => now()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'months_count' => 1,
                'gross_amount' => 900,
                'net_amount' => 900,
                'payment_status' => 'paid',
            ]);
            DB::connection('tenant')->table('personal_access_tokens')->insert([
                'id' => 1,
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'name' => 'mobile-wl',
                'token' => hash('sha256', 'wl-token'),
                'abilities' => '["clinic:' . $whiteLabelClinic->id . '"]',
                'last_used_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DeviceToken::create([
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'token' => 'fcm-wl-device-1',
                'platform' => 'ios',
            ]);
            ClinicVideo::create([
                'clinic_id' => $whiteLabelClinic->id,
                'branch_id' => $branch->id,
                'title' => 'فيديو توعوي معزول',
                'video_path' => 'videos/wl.mp4',
                'duration_seconds' => 30,
                'moderation_status' => 'approved',
            ]);
            VideoCall::create([
                'clinic_id' => $whiteLabelClinic->id,
                'clinic_staff_id' => $doctor->id,
                'patient_id' => $patient->id,
                'patient_name' => $patient->name,
                'room_id' => 'room-wl-1',
                'status' => 'ongoing',
                'started_at' => now()->subMinutes(15),
                'ended_at' => now(),
            ]);
            AccountDeletionRequest::create([
                'clinic_id' => $whiteLabelClinic->id,
                'patient_id' => $patient->id,
                'patient_name' => $patient->name,
                'patient_phone' => $patient->phone,
                'status' => 'pending',
            ]);
        });

        // Simulate Super Admin HTTP request context (central bypass pointing default tenant connection to dlinic_app!)
        $tenantManager->enableCentralBypass();
        $this->actingAs($admin, 'web');

        // 1. ClinicController::show() sees white-label clinic's isolated data
        $showResponse = $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ])->get(route('admin.clinics.show', $whiteLabelClinic));
        $showResponse->assertOk();
        $showResponse->assertSee('فرع وايت ليبل المعزول');
        $showResponse->assertSee('مريض وايت ليبل');
        $showResponse->assertSee('د. سارة المستقلة');
        $showResponse->assertDontSee('فرع مشترك');

        // 2. DoctorKycService sees both clinics and approves WL doctor without touching shared DB
        $kycService = app(DoctorKycService::class);
        $kycListing = $kycService->listing([]);
        $this->assertEquals(1, $kycListing['pendingCount']);
        $this->assertEquals(1, $kycListing['approvedCount']);
        $this->assertCount(2, $kycListing['doctors']);

        $kycService->approve(1, $admin->id, $whiteLabelClinic->id);
        $wlDoctorStatus = $tenantManager->runInDatabase('dlinic_clinic_wl', fn () => ClinicStaff::withoutGlobalScopes()->whereKey(1)->value('kyc_status'));
        $this->assertEquals('approved', $wlDoctorStatus);

        // 3. MobileSessionService sees tokens from both DBs and revokes ONLY WL token #1 when clinic_id is provided
        $sessionService = app(MobileSessionService::class);
        $sessions = $sessionService->paginate([]);
        $this->assertEquals(2, $sessions['totalTokens']);
        $this->assertEquals(2, $sessions['patientTokensCount']);
        $patientSessions = $sessionService->paginate(['tokenable_type' => 'patient']);
        $staffSessions = $sessionService->paginate(['tokenable_type' => 'staff']);
        $this->assertSame(2, $patientSessions['tokens']->total());
        $this->assertSame(0, $staffSessions['tokens']->total());
        $this->assertSame(2, $staffSessions['patientTokensCount']);

        $sessionService->revoke(1, $whiteLabelClinic->id);
        $this->assertEquals(1, $tenantManager->runInDatabase('dlinic_app', fn () => DB::connection('tenant')->table('personal_access_tokens')->count()));
        $this->assertEquals(0, $tenantManager->runInDatabase('dlinic_clinic_wl', fn () => DB::connection('tenant')->table('personal_access_tokens')->count()));

        // 4. ContentModerationService sees and moderates WL video
        $modService = app(ContentModerationService::class);
        $modListing = $modService->listing('videos', 'all', null, null);
        $this->assertEquals(1, $modListing['stats']['total_videos']);
        $modService->moderate('video', 1, 'ban', 'محتوى تجريبي', $whiteLabelClinic->id);
        $this->assertEquals('banned', $tenantManager->runInDatabase('dlinic_clinic_wl', fn () => ClinicVideo::withoutGlobalScopes()->whereKey(1)->value('moderation_status')));

        // 5. PlatformMonitorService::telehealth() aggregates calls across both DBs
        $telehealth = app(PlatformMonitorService::class)->telehealth();
        $this->assertEquals(1, $telehealth['active']);
        $this->assertGreaterThanOrEqual(25, $telehealth['minutes']);
        $this->assertTrue($telehealth['monthlyByClinic']->has($workspaceClinic->id));
        $this->assertTrue($telehealth['monthlyByClinic']->has($whiteLabelClinic->id));

        // 6. BillingService sees WL subscriptions and patient payments
        $billingService = app(BillingService::class);
        $this->assertCount(2, $billingService->getPaginatedSubscriptions([], 10));
        $today = now()->toDateString();
        $this->assertCount(2, $billingService->getPaginatedSubscriptions(['from_date' => $today, 'to_date' => $today], 10));
        $this->assertCount(0, $billingService->getPaginatedSubscriptions(['to_date' => now()->subDay()->toDateString()], 10));
        $payments = $billingService->getPaginatedPatientPayments([], 10);
        $this->assertCount(1, $payments);
        $this->assertEquals('TX-WL-999', $payments->first()->transaction_id);

        // 7. PlatformBroadcastService::store() sees WL device tokens in its isolated DB
        \Illuminate\Support\Facades\Queue::fake();
        $broadcastCount = app(PlatformBroadcastService::class)->store([
            'title' => 'إشعار اختباري',
            'message' => 'رسالة اختبارية للعيادة المستقلة',
            'target_audience' => 'clinic',
            'clinic_id' => $whiteLabelClinic->id,
            'platform' => 'all',
        ], $admin->id, '127.0.0.1', 'PHPUnit');
        $this->assertEquals(1, $broadcastCount);

        // 8. AccountDeletionRequestService sees and holds WL deletion request
        $deletionService = app(AccountDeletionRequestService::class);
        $deletionList = $deletionService->paginate(null);
        $this->assertCount(1, $deletionList);
        $wlDeletion = $deletionList->first();
        $deletionService->review($wlDeletion, 'hold', 'مراجعة قانونية', $admin->id);
        $this->assertEquals('legal_hold', $tenantManager->runInDatabase('dlinic_clinic_wl', fn () => AccountDeletionRequest::withoutGlobalScopes()->whereKey($wlDeletion->id)->value('status')));

        // 9. BranchService sees branches across both DBs and creates new branch inside WL DB
        $branchService = app(BranchService::class);
        $this->assertCount(2, $branchService->getPaginated([], 10));
        $branchService->store([
            'clinic_id' => $whiteLabelClinic->id,
            'name' => 'فرع ثانٍ معزول',
            'address' => 'عنوان ثانٍ',
            'status' => 'active',
        ]);
        $this->assertEquals(2, $tenantManager->runInDatabase('dlinic_clinic_wl', fn () => Branch::withoutGlobalScopes()->count()));
        $this->assertEquals(1, $tenantManager->runInDatabase('dlinic_app', fn () => Branch::withoutGlobalScopes()->count()));

        // 10. One-way rule also rejects downgrading WL clinic via ClinicService
        $this->expectException(ValidationException::class);
        app(ClinicService::class)->changeAppType($whiteLabelClinic, 'workspace');
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\AdminRole;
use App\Models\Clinic;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\Admin\ClinicService;
use App\Services\FileUploadService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Role;
use Modules\Clinic\Models\Specialty;
use Modules\Payment\Models\ClinicBilling;
use RuntimeException;
use Tests\Support\AuthenticatesWebSessions;
use Tests\TestCase;

class ClinicUpdateAtomicityTest extends TestCase
{
    use AuthenticatesWebSessions, RefreshDatabase;

    private Clinic $clinic;
    private ClinicStaff $doctor;
    private ClinicBilling $billing;
    private Package $package;
    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::set('local', Storage::fake('clinic-atomicity-local-' . getmypid()));
        Storage::set('public', Storage::fake('clinic-atomicity-public-' . getmypid()));

        app(AdminPermissionSetupService::class)->syncCatalog();

        $owner = User::factory()->create();
        $specialty = Specialty::create(['name' => 'General', 'is_active' => true]);
        $this->package = Package::create([
            'name' => 'Basic',
            'price' => 100,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $owner->id,
            'specialty_id' => $specialty->id,
            'name' => 'Original Clinic',
            'doctor_name' => 'Original Doctor',
            'doctor_phone' => '01011112222',
            'doctor_email' => 'doctor@example.test',
            'primary_color' => '#123456',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'logo' => 'clinics/logos/original.png',
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Owner',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => $this->clinic->doctor_name,
            'phone' => $this->clinic->doctor_phone,
            'email' => $this->clinic->doctor_email,
            'password' => bcrypt('Password123!'),
            'kyc_status' => 'pending',
            'is_active' => false,
            'syndicate_card_path' => 'kyc/syndicate/original.pdf',
            'medical_license_path' => 'kyc/licenses/original-license.pdf',
        ]);

        $this->billing = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'billing_cycle' => 'monthly',
            'amount' => 100,
            'gross_amount' => 100,
            'net_amount' => 100,
            'payment_status' => 'paid',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
        ])->fresh();

        Storage::disk('public')->put($this->clinic->logo, 'original-logo');
        Storage::disk('local')->put($this->doctor->syndicate_card_path, 'original-syndicate');
        Storage::disk('local')->put($this->doctor->medical_license_path, 'original-license');

        $this->operator = User::factory()->create(['is_super_admin' => true]);
        $adminRole = AdminRole::create(['name' => 'atomicity-op-' . $this->operator->id, 'guard_name' => 'web']);
        $adminRole->syncPermissions([
            'admin.clinics.update',
            'admin.clinics.toggle-status',
            'admin.subscriptions.update',
            'admin.doctor-kyc.approve',
        ]);
        $this->operator->assignRole($adminRole);

        $this->clinic->refresh();
        $this->doctor->refresh();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Updated Clinic',
            'doctor_name' => 'Updated Doctor',
            'doctor_phone' => '01099998888',
            'doctor_email' => 'updated@example.test',
            'specialty_id' => $this->clinic->specialty_id,
            'primary_color' => '#654321',
            'status' => 'suspended',
            'starts_at' => '2026-02-01',
            'ends_at' => '2027-01-31',
            'kyc_status' => 'approved',
        ], $overrides);
    }

    public function test_doctor_phone_cannot_be_changed_to_another_staff_members_number(): void
    {
        $this->actingAs($this->operator, 'web');
        ClinicStaff::create([
            'clinic_id' => $this->clinic->id, 'role_id' => $this->doctor->role_id, 'staff_type' => 'nurse', 'name' => 'Nurse',
            'phone' => '01099998888', 'password' => bcrypt('Password123!'),
        ]);
        try {
            app(ClinicService::class)->update($this->clinic, $this->payload(['doctor_phone' => '+20 10 9999 8888']));
            $this->fail('Expected validation error.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('doctor_phone', $exception->errors());
        }
        $this->assertSame('01011112222', $this->clinic->fresh()->doctor_phone);
        $this->assertSame('01011112222', $this->doctor->fresh()->phone);
    }

    public function test_tenant_failure_compensates_central_clinic_and_preserves_old_files(): void
    {
        $this->actingAs($this->operator, 'web');

        $clinicBefore = $this->clinic->getAttributes();
        $doctorBefore = $this->doctor->getAttributes();
        $billingBefore = $this->billing->getAttributes();

        $activityLogMock = $this->mock(ActivityLogService::class);
        $activityLogMock->shouldReceive('log')
            ->once()
            ->andThrow(new RuntimeException('Simulated tenant stage failure'));

        $logo = UploadedFile::fake()->image('replacement-logo.png', 200, 200);
        $kycFiles = [
            'syndicate_card' => UploadedFile::fake()->create('replacement-syndicate.pdf', 10, 'application/pdf'),
            'medical_license' => UploadedFile::fake()->create('replacement-license.pdf', 10, 'application/pdf'),
        ];

        try {
            app(ClinicService::class)->update($this->clinic, $this->payload(), $logo, $kycFiles);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated tenant stage failure', $e->getMessage());
        }

        // Central clinic must be compensated back to exact pre-update state.
        $this->assertSame($clinicBefore, $this->clinic->fresh()->getAttributes());
        // Tenant records must be rolled back.
        $this->assertSame($doctorBefore, $this->doctor->fresh()->getAttributes());
        $this->assertSame($billingBefore, $this->billing->fresh()->getAttributes());

        // Old files must remain intact and no staged replacement files may remain.
        $this->assertSame(['clinics/logos/original.png'], Storage::disk('public')->allFiles());
        $this->assertEqualsCanonicalizing(
            ['kyc/syndicate/original.pdf', 'kyc/licenses/original-license.pdf'],
            Storage::disk('local')->allFiles()
        );
        $this->assertSame('original-logo', Storage::disk('public')->get('clinics/logos/original.png'));
        $this->assertSame('original-syndicate', Storage::disk('local')->get('kyc/syndicate/original.pdf'));
    }

    public function test_file_upload_failure_cleans_up_earlier_staged_files_and_keeps_originals(): void
    {
        $this->actingAs($this->operator, 'web');

        $clinicBefore = $this->clinic->getAttributes();
        $doctorBefore = $this->doctor->getAttributes();

        $realUploadService = app(FileUploadService::class);
        $mockUploadService = $this->mock(FileUploadService::class);
        $mockUploadService->shouldReceive('upload')
            ->once()
            ->andReturnUsing(fn (UploadedFile $file, string $folder) => $realUploadService->upload($file, $folder));
        $mockUploadService->shouldReceive('uploadPrivate')
            ->once()
            ->andThrow(new RuntimeException('Simulated private upload failure'));
        $mockUploadService->shouldReceive('delete')
            ->once()
            ->andReturnUsing(fn (?string $path) => $realUploadService->delete($path));

        $logo = UploadedFile::fake()->image('replacement-logo.png', 200, 200);
        $kycFiles = [
            'syndicate_card' => UploadedFile::fake()->create('replacement-syndicate.pdf', 10, 'application/pdf'),
        ];

        try {
            app(ClinicService::class)->update($this->clinic, $this->payload(), $logo, $kycFiles);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated private upload failure', $e->getMessage());
        }

        $this->assertSame($clinicBefore, $this->clinic->fresh()->getAttributes());
        $this->assertSame($doctorBefore, $this->doctor->fresh()->getAttributes());
        $this->assertSame(['clinics/logos/original.png'], Storage::disk('public')->allFiles());
        $this->assertEqualsCanonicalizing(
            ['kyc/syndicate/original.pdf', 'kyc/licenses/original-license.pdf'],
            Storage::disk('local')->allFiles()
        );
    }

    public function test_successful_update_commits_both_sides_and_removes_only_replaced_old_files(): void
    {
        $this->actingAs($this->operator, 'web');

        $logo = UploadedFile::fake()->image('replacement-logo.png', 200, 200);
        $kycFiles = [
            'syndicate_card' => UploadedFile::fake()->create('replacement-syndicate.pdf', 10, 'application/pdf'),
        ];

        $updated = app(ClinicService::class)->update($this->clinic, $this->payload(), $logo, $kycFiles);

        $this->assertSame('Updated Clinic', $updated->name);
        $this->assertSame('suspended', $updated->status);
        $this->assertNotSame('clinics/logos/original.png', $updated->logo);
        $this->assertTrue(Storage::disk('public')->exists($updated->logo));
        $this->assertFalse(Storage::disk('public')->exists('clinics/logos/original.png'));

        $doctor = $this->doctor->fresh();
        $this->assertSame('Updated Doctor', $doctor->name);
        $this->assertSame('01099998888', $doctor->phone);
        $this->assertSame('approved', $doctor->kyc_status);
        $this->assertTrue($doctor->is_active);
        $this->assertNotSame('kyc/syndicate/original.pdf', $doctor->syndicate_card_path);
        $this->assertTrue(Storage::disk('local')->exists($doctor->syndicate_card_path));
        $this->assertFalse(Storage::disk('local')->exists('kyc/syndicate/original.pdf'));

        // Unreplaced KYC document must remain intact.
        $this->assertSame('kyc/licenses/original-license.pdf', $doctor->medical_license_path);
        $this->assertTrue(Storage::disk('local')->exists('kyc/licenses/original-license.pdf'));

        $billing = $this->billing->fresh();
        $this->assertSame('2026-02-01', $billing->starts_at->toDateString());
        $this->assertSame('2027-01-31', $billing->ends_at->toDateString());
    }

    public static function centralCompensationScenarios(): array
    {
        return ['ordinary failure' => [false], 'independent central change' => [true]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('centralCompensationScenarios')]
    public function test_multi_database_tenant_failure_compensates_committed_central_clinic(bool $concurrentChange): void
    {
        $this->actingAs($this->operator, 'web');

        $isolatedPath = tempnam(sys_get_temp_dir(), 'clinic_saga_isolated_');
        $this->assertNotFalse($isolatedPath);

        $isolatedClinic = $this->clinic->replicate(['slug', 'workspace_short_code', 'workspace_qr_token']);
        $isolatedClinic->fill([
            'name' => 'Isolated Original',
            'doctor_name' => 'Isolated Doctor',
            'doctor_phone' => '01033334444',
            'app_type' => 'white_label',
            'database_name' => 'isolated_saga_clinic',
            'logo' => 'clinics/logos/isolated-original.png',
        ]);
        $isolatedClinic->save();
        $isolatedClinic->refresh();

        Storage::disk('public')->put('clinics/logos/isolated-original.png', 'isolated-original-logo');

        config([
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'tenant',
            'tenancy.multi_database' => true,
            'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths' => [
                'isolated_saga_clinic' => $isolatedPath,
            ],
            'database.connections.tenant' => [
                'driver' => 'sqlite',
                'database' => $isolatedPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('tenant');

        $manager = app(TenantManager::class);

        try {
            $manager->runInDatabase($isolatedClinic->getDatabaseName(), function () use ($isolatedClinic, $manager): void {
                $this->assertSame(0, Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--path' => $manager->getTenantMigrationPaths(),
                    '--force' => true,
                ]));

                $role = Role::create([
                    'clinic_id' => $isolatedClinic->id,
                    'name' => 'Owner',
                    'is_default' => true,
                ]);

                ClinicStaff::create([
                    'clinic_id' => $isolatedClinic->id,
                    'role_id' => $role->id,
                    'name' => $isolatedClinic->doctor_name,
                    'phone' => $isolatedClinic->doctor_phone,
                    'staff_type' => 'doctor',
                    'password' => bcrypt('Password123!'),
                    'kyc_status' => 'pending',
                    'is_active' => false,
                    'syndicate_card_path' => 'kyc/syndicate/isolated-original.pdf',
                ]);
            });

            Storage::disk('local')->put('kyc/syndicate/isolated-original.pdf', 'isolated-original-doc');

            $centralBefore = $isolatedClinic->fresh()->getAttributes();
            if ($concurrentChange) {
                $this->travel(1)->minutes();
            }

            $this->mock(ActivityLogService::class)
                ->shouldReceive('log')
                ->once()
                ->andReturnUsing(function () use ($isolatedClinic, $concurrentChange): void {
                    if ($concurrentChange) {
                        DB::connection($isolatedClinic->getConnectionName())->table('clinics')
                            ->where('id', $isolatedClinic->id)->update([
                                'name' => 'Concurrent change must survive', 'updated_at' => now()->toDateTimeString(),
                            ]);
                    }
                    throw new RuntimeException('Simulated multi-db tenant failure');
                });

            $logo = UploadedFile::fake()->image('isolated-new.png', 200, 200);
            $kycFiles = [
                'syndicate_card' => UploadedFile::fake()->create('isolated-new.pdf', 10, 'application/pdf'),
            ];

            try {
                app(ClinicService::class)->update($isolatedClinic, $this->payload([
                    'name' => 'Isolated Updated',
                    'doctor_name' => 'Isolated Doctor Updated',
                    'doctor_phone' => '01055556666',
                ]), $logo, $kycFiles);
                $this->fail('Expected RuntimeException was not thrown.');
            } catch (RuntimeException $e) {
                $this->assertSame('Simulated multi-db tenant failure', $e->getMessage());
            }

            // Restore our own fields while preserving an independent writer's field.
            if ($concurrentChange) {
                $centralBefore['name'] = 'Concurrent change must survive';
                $centralBefore['updated_at'] = now()->toDateTimeString();
            }
            $this->assertSame($centralBefore, $isolatedClinic->fresh()->getAttributes());

            // Tenant DB must remain at pre-update state.
            $manager->runInDatabase($isolatedClinic->getDatabaseName(), function (): void {
                $doctor = ClinicStaff::firstOrFail();
                $this->assertSame('Isolated Doctor', $doctor->name);
                $this->assertSame('01033334444', $doctor->phone);
                $this->assertSame('pending', $doctor->kyc_status);
                $this->assertFalse($doctor->is_active);
                $this->assertSame('kyc/syndicate/isolated-original.pdf', $doctor->syndicate_card_path);
            });

            // Original files must remain intact and staged files must be removed.
            $this->assertTrue(Storage::disk('public')->exists('clinics/logos/isolated-original.png'));
            $this->assertTrue(Storage::disk('local')->exists('kyc/syndicate/isolated-original.pdf'));
            $this->assertCount(2, Storage::disk('public')->allFiles());
            $this->assertCount(3, Storage::disk('local')->allFiles());
        } finally {
            DB::setDefaultConnection('sqlite');
            DB::purge('tenant');
            config([
                'tenancy.simulate_multi_database_in_tests' => false,
                'tenancy.multi_database' => false,
            ]);
            @unlink($isolatedPath);
        }
    }

    public function test_clinic_contract_date_update_rejects_overlapping_subscription_period_and_compensates(): void
    {
        $this->actingAs($this->operator, 'web');

        // Create a newer active subscription (2027-01-01 to 2027-06-30) alongside the existing 2026 invoice.
        $newerBilling = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'billing_cycle' => 'monthly',
            'amount' => 100,
            'gross_amount' => 100,
            'net_amount' => 100,
            'payment_status' => 'paid',
            'starts_at' => '2027-01-01',
            'ends_at' => '2027-06-30',
        ])->fresh();

        $clinicBefore = $this->clinic->fresh()->getAttributes();

        try {
            // Attempting to shift the active invoice's start into 2026 overlaps the 2026 invoice.
            app(ClinicService::class)->update($this->clinic, $this->payload([
                'starts_at' => '2026-06-01',
                'ends_at' => '2027-06-30',
            ]));
            $this->fail('Expected ValidationException for overlapping subscription period.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('starts_at', $e->errors());
        }

        // Central clinic and active billing must remain unchanged.
        $this->assertSame($clinicBefore['starts_at'], $this->clinic->fresh()->getAttributes()['starts_at']);
        $this->assertSame($clinicBefore['ends_at'], $this->clinic->fresh()->getAttributes()['ends_at']);
        $this->assertSame('2027-01-01', $newerBilling->fresh()->starts_at->toDateString());
        $this->assertSame('2027-06-30', $newerBilling->fresh()->ends_at->toDateString());
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\AdminRole;
use App\Models\Clinic;
use App\Models\User;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\Admin\ClinicService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Services\OtpSenderService;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Role;
use Modules\Clinic\Models\Specialty;
use Modules\Payment\Models\ClinicBilling;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\AuthenticatesWebSessions;
use Tests\TestCase;

class ClinicUpdateAuthorizationTest extends TestCase
{
    use AuthenticatesWebSessions, RefreshDatabase;

    private Clinic $clinic;
    private ClinicStaff $doctor;
    private ClinicBilling $billing;
    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
        Storage::set('local', Storage::fake('clinic-update-local-'.getmypid()));
        Storage::set('public', Storage::fake('clinic-update-public-'.getmypid()));
        app(AdminPermissionSetupService::class)->syncCatalog();
        $owner = User::factory()->create();
        $specialty = Specialty::create(['name' => 'General', 'is_active' => true]);
        $this->package = Package::create([
            'name' => 'Basic', 'price' => 100, 'billing_cycle' => 'monthly', 'is_active' => true,
        ]);
        $this->clinic = Clinic::create([
            'user_id' => $owner->id, 'specialty_id' => $specialty->id,
            'name' => 'Original clinic', 'doctor_name' => 'Original doctor',
            'doctor_phone' => '01011112222', 'doctor_email' => 'doctor@example.test',
            'primary_color' => '#123456', 'app_type' => 'workspace', 'status' => 'active',
            'starts_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'logo' => 'clinics/logos/original.png',
        ]);
        $role = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'Owner', 'is_default' => true]);
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id, 'role_id' => $role->id, 'staff_type' => 'doctor',
            'name' => $this->clinic->doctor_name, 'phone' => $this->clinic->doctor_phone,
            'email' => $this->clinic->doctor_email, 'password' => bcrypt('Password123!'),
            'kyc_status' => 'pending', 'is_active' => false, 'syndicate_card_path' => 'kyc/syndicate/original.pdf',
        ]);
        $this->billing = $this->createBilling();
        Storage::disk('public')->put($this->clinic->logo, 'original-logo');
        Storage::disk('local')->put($this->doctor->syndicate_card_path, 'original-document');
        $this->clinic->refresh();
        $this->doctor->refresh();
    }

    private function operator(array $permissions = ['admin.clinics.update']): User
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $role = AdminRole::create(['name' => 'operator-'.$user->id, 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user->assignRole($role);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Updated clinic', 'doctor_name' => 'Updated doctor',
            'doctor_phone' => $this->clinic->doctor_phone, 'doctor_email' => $this->clinic->doctor_email,
            'specialty_id' => $this->clinic->specialty_id, 'primary_color' => '#654321',
            'status' => $this->clinic->status,
            'starts_at' => $this->clinic->starts_at->toDateString(),
            'ends_at' => $this->clinic->ends_at->toDateString(),
        ], $overrides);
    }

    private function createBilling(array $overrides = []): ClinicBilling
    {
        return ClinicBilling::create(array_replace([
            'clinic_id' => $this->clinic->id, 'package_id' => $this->package->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION, 'billing_cycle' => 'monthly',
            'amount' => 100, 'gross_amount' => 100, 'net_amount' => 100, 'payment_status' => 'paid',
            'starts_at' => '2026-01-01', 'ends_at' => '2026-12-31',
        ], $overrides))->fresh();
    }

    public static function unauthorizedChanges(): array
    {
        return [
            'approve doctor' => [['kyc_status' => 'approved']],
            'reject doctor' => [['kyc_status' => 'rejected']],
            'suspend clinic' => [['status' => 'suspended']],
            'change invoice start' => [['starts_at' => '2026-02-01']],
            'change invoice end' => [['ends_at' => '2027-01-31']],
            'combined escalation' => [['kyc_status' => 'approved', 'status' => 'suspended', 'ends_at' => '2027-01-31']],
        ];
    }

    #[DataProvider('unauthorizedChanges')]
    public function test_update_permission_cannot_perform_sensitive_changes_or_leave_partial_writes(array $changes): void
    {
        $before = [$this->clinic->getAttributes(), $this->doctor->getAttributes(), $this->billing->getAttributes()];
        $logs = DB::table('activity_logs')->count();
        $files = $this->payload($changes + [
            'logo' => UploadedFile::fake()->image('replacement.png', 200, 200),
            'syndicate_card' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf'),
        ]);

        $this->actingAs($this->operator(), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $files)->assertForbidden();

        $this->assertSame($before, [$this->clinic->fresh()->getAttributes(), $this->doctor->fresh()->getAttributes(), $this->billing->fresh()->getAttributes()]);
        $this->assertSame($logs, DB::table('activity_logs')->count());
        $this->assertSame(['clinics/logos/original.png'], Storage::disk('public')->allFiles());
        $this->assertSame(['kyc/syndicate/original.pdf'], Storage::disk('local')->allFiles());
    }

    public function test_ordinary_edit_preserves_separately_edited_invoice_and_suspended_doctor(): void
    {
        $this->doctor->update([
            'kyc_status' => 'approved', 'is_active' => false,
            'kyc_verified_at' => '2026-01-01 12:00:00', 'kyc_verified_by' => $this->clinic->user_id,
        ]);
        $this->billing->update(['starts_at' => '2026-03-01', 'ends_at' => '2026-11-30']);
        $doctorBefore = $this->doctor->refresh()->getAttributes();
        $billingBefore = $this->billing->refresh()->getAttributes();

        $this->actingAs($this->operator(), 'web')->putJson(route('admin.clinics.update', $this->clinic),
            $this->payload(['kyc_status' => 'approved']))->assertRedirect();

        $this->assertSame('Updated clinic', $this->clinic->fresh()->name);
        $this->assertSame('Updated doctor', $this->doctor->fresh()->name);
        foreach (['kyc_status', 'is_active', 'kyc_verified_at', 'kyc_verified_by'] as $key) {
            $this->assertSame($doctorBefore[$key], $this->doctor->fresh()->getAttributes()[$key]);
        }
        $this->assertSame($billingBefore, $this->billing->fresh()->getAttributes());
    }

    public static function permittedChanges(): array
    {
        return [
            'approve' => ['admin.doctor-kyc.approve', ['kyc_status' => 'approved']],
            'reject' => ['admin.doctor-kyc.reject', ['kyc_status' => 'rejected']],
            'suspend' => ['admin.clinics.toggle-status', ['status' => 'suspended']],
            'invoice dates' => ['admin.subscriptions.update', ['starts_at' => '2026-02-01', 'ends_at' => '2027-01-31']],
        ];
    }

    #[DataProvider('permittedChanges')]
    public function test_each_sensitive_change_works_with_its_own_permission(string $permission, array $changes): void
    {
        $user = $this->operator(['admin.clinics.update', $permission]);
        $this->actingAs($user, 'web')->putJson(route('admin.clinics.update', $this->clinic), $this->payload($changes))->assertRedirect();

        $clinic = $this->clinic->fresh();
        $doctor = $this->doctor->fresh();
        $billing = $this->billing->fresh();
        $this->assertSame('Updated clinic', $clinic->name);
        $this->assertSame($changes['status'] ?? 'active', $clinic->status);
        $this->assertSame($changes['kyc_status'] ?? 'pending', $doctor->kyc_status);
        $this->assertSame(($changes['kyc_status'] ?? null) === 'approved', $doctor->is_active);
        if (isset($changes['kyc_status'])) {
            $this->assertSame($user->id, (int) $doctor->kyc_verified_by);
            $this->assertNotNull($doctor->kyc_verified_at);
        }
        foreach (['starts_at' => '2026-01-01', 'ends_at' => '2026-12-31'] as $key => $original) {
            $this->assertSame($changes[$key] ?? $original, $clinic->{$key}->toDateString());
            $this->assertSame($changes[$key] ?? $original, $billing->{$key}->toDateString());
        }
    }

    public static function unrelatedPermissions(): array
    {
        return [
            'approver cannot reject' => ['admin.doctor-kyc.approve', ['kyc_status' => 'rejected']],
            'rejector cannot approve' => ['admin.doctor-kyc.reject', ['kyc_status' => 'approved']],
            'status editor cannot edit invoice' => ['admin.clinics.toggle-status', ['ends_at' => '2027-01-31']],
            'invoice editor cannot suspend' => ['admin.subscriptions.update', ['status' => 'suspended']],
            'approver cannot combine suspension' => ['admin.doctor-kyc.approve', ['kyc_status' => 'approved', 'status' => 'suspended']],
        ];
    }

    #[DataProvider('unrelatedPermissions')]
    public function test_one_sensitive_permission_does_not_imply_another(string $permission, array $changes): void
    {
        $before = [$this->clinic->getAttributes(), $this->doctor->getAttributes(), $this->billing->getAttributes()];
        $this->actingAs($this->operator(['admin.clinics.update', $permission]), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload($changes))->assertForbidden();
        $this->assertSame($before, [$this->clinic->fresh()->getAttributes(), $this->doctor->fresh()->getAttributes(), $this->billing->fresh()->getAttributes()]);
    }

    public function test_reactivation_requires_status_permission_and_leaves_doctor_and_invoice_unchanged(): void
    {
        $this->clinic->update(['status' => 'suspended']);
        $this->actingAs($this->operator(), 'web')->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['status' => 'active']))->assertForbidden();
        $this->assertSame('suspended', $this->clinic->fresh()->status);
        $this->actingAs($this->operator(['admin.clinics.update', 'admin.clinics.toggle-status']), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['status' => 'active']))->assertRedirect();
        $this->assertSame('active', $this->clinic->fresh()->status);
        $this->assertFalse($this->doctor->fresh()->is_active);
    }

    public function test_returning_to_pending_requires_rejection_permission_and_revokes_activation(): void
    {
        $this->doctor->update(['kyc_status' => 'approved', 'is_active' => true, 'kyc_verified_at' => now(), 'kyc_verified_by' => $this->clinic->user_id]);
        $this->actingAs($this->operator(), 'web')->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['kyc_status' => 'pending']))->assertForbidden();
        $this->assertTrue($this->doctor->fresh()->is_active);
        $this->actingAs($this->operator(['admin.clinics.update', 'admin.doctor-kyc.reject']), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['kyc_status' => 'pending']))->assertRedirect();
        $doctor = $this->doctor->fresh();
        $this->assertSame('pending', $doctor->kyc_status);
        $this->assertFalse($doctor->is_active);
        $this->assertNull($doctor->kyc_verified_at);
        $this->assertNull($doctor->kyc_verified_by);
    }

    public function test_invoice_sync_only_updates_changed_dates_on_latest_subscription(): void
    {
        $this->billing->update(['ends_at' => '2026-03-01']);
        $latest = $this->createBilling(['starts_at' => '2026-03-01', 'ends_at' => '2026-11-30']);
        $addon = $this->createBilling(['invoice_type' => ClinicBilling::TYPE_ADDON, 'billing_cycle' => 'one_time']);
        $oldBilling = $this->billing->getAttributes();
        $oldAddon = $addon->getAttributes();
        $this->actingAs($this->operator(['admin.clinics.update', 'admin.subscriptions.update']), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['ends_at' => '2027-01-31']))->assertRedirect();
        $this->assertSame('2027-01-31', $latest->fresh()->ends_at->toDateString());
        $this->assertSame('2026-03-01', $latest->fresh()->starts_at->toDateString());
        $this->assertSame($oldBilling, $this->billing->fresh()->getAttributes());
        $this->assertSame($oldAddon, $addon->fresh()->getAttributes());
    }

    public function test_clinic_contract_edit_cannot_create_overlapping_invoice_periods(): void
    {
        $this->billing->update(['ends_at' => '2026-03-01']);
        $latest = $this->createBilling(['starts_at' => '2026-03-01', 'ends_at' => '2026-12-31']);
        $clinicBefore = $this->clinic->getAttributes();
        $billingBefore = $latest->getAttributes();
        $this->actingAs($this->operator(['admin.clinics.update', 'admin.subscriptions.update']), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['starts_at' => '2026-02-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('starts_at');
        $this->assertSame($clinicBefore, $this->clinic->fresh()->getAttributes());
        $this->assertSame($billingBefore, $latest->fresh()->getAttributes());
    }

    #[DataProvider('unauthorizedChanges')]
    public function test_direct_service_calls_enforce_permissions_before_uploading_files(array $changes): void
    {
        $this->actingAs($this->operator(), 'web');
        try {
            app(ClinicService::class)->update($this->clinic, $this->payload($changes),
                UploadedFile::fake()->image('new.png', 200, 200),
                ['syndicate_card' => UploadedFile::fake()->create('new.pdf', 10, 'application/pdf')]);
            $this->fail('The service must reject unauthorized approval.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertSame('Original clinic', $this->clinic->fresh()->name);
        $this->assertFalse($this->doctor->fresh()->is_active);
        $this->assertSame(['clinics/logos/original.png'], Storage::disk('public')->allFiles());
        $this->assertSame(['kyc/syndicate/original.pdf'], Storage::disk('local')->allFiles());
    }

    public function test_direct_service_calls_cannot_mass_assign_routing_or_package_fields(): void
    {
        $this->actingAs($this->operator(), 'web');
        app(ClinicService::class)->update($this->clinic, $this->payload([
            'package_id' => 999, 'app_type' => 'white_label', 'database_name' => 'another_tenant',
            'user_id' => 999, 'logo' => 'injected.png', 'is_active' => true, 'kyc_verified_by' => 999,
        ]));
        $clinic = $this->clinic->fresh();
        $this->assertSame('workspace', $clinic->app_type);
        $this->assertNull($clinic->database_name);
        $this->assertSame($this->clinic->user_id, $clinic->user_id);
        $this->assertSame('clinics/logos/original.png', $clinic->logo);
        $this->assertSame($this->package->id, $this->billing->fresh()->package_id);
        $this->assertFalse($this->doctor->fresh()->is_active);
    }

    public function test_authorization_uses_persisted_state_even_if_the_caller_changes_its_model(): void
    {
        $this->actingAs($this->operator(), 'web');
        $this->clinic->status = 'suspended';
        $this->clinic->ends_at = '2027-01-31';
        try {
            app(ClinicService::class)->update($this->clinic, $this->payload());
            $this->fail('Dirty caller state must not bypass authorization.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertSame('active', $this->clinic->fresh()->status);
        $this->assertSame('2026-12-31', $this->billing->fresh()->ends_at->toDateString());
    }

    public function test_contract_dates_still_require_permission_when_no_invoice_exists(): void
    {
        $this->billing->delete();
        $this->actingAs($this->operator(), 'web')->putJson(route('admin.clinics.update', $this->clinic),
            $this->payload(['ends_at' => '2027-01-31']))->assertForbidden();
        $this->assertSame('2026-12-31', $this->clinic->fresh()->ends_at->toDateString());
        $this->actingAs($this->operator(['admin.clinics.update', 'admin.subscriptions.update']), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['ends_at' => '2027-01-31']))->assertRedirect();
        $this->assertSame('2027-01-31', $this->clinic->fresh()->ends_at->toDateString());
        $this->assertDatabaseCount('clinic_billing', 0);
    }

    public function test_invoice_dates_cannot_become_inverted_after_syncing_a_changed_contract_date(): void
    {
        $this->billing->update(['starts_at' => '2026-07-01']);
        $clinicBefore = $this->clinic->fresh()->getAttributes();
        $billingBefore = $this->billing->fresh()->getAttributes();
        $this->actingAs($this->operator(['admin.clinics.update', 'admin.subscriptions.update']), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['ends_at' => '2026-06-30']))
            ->assertUnprocessable()->assertJsonValidationErrors('ends_at');
        $this->assertSame($clinicBefore, $this->clinic->fresh()->getAttributes());
        $this->assertSame($billingBefore, $this->billing->fresh()->getAttributes());
    }

    public function test_sensitive_permissions_without_clinic_update_cannot_use_general_edit(): void
    {
        $this->actingAs($this->operator(['admin.doctor-kyc.approve', 'admin.clinics.toggle-status', 'admin.subscriptions.update']), 'web')
            ->putJson(route('admin.clinics.update', $this->clinic), $this->payload(['kyc_status' => 'approved']))->assertForbidden();
        $this->expectException(HttpException::class);
        app(ClinicService::class)->update($this->clinic, $this->payload());
    }

    public function test_clinic_creator_cannot_bypass_doctor_approval_through_creation(): void
    {
        $payload = $this->payload([
            'name' => 'New clinic', 'doctor_phone' => '01099998888', 'app_type' => 'workspace',
            'package_id' => $this->package->id, 'kyc_status' => 'approved',
        ]);
        $this->actingAs($this->operator(['admin.clinics.create']), 'web')
            ->postJson(route('admin.clinics.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('clinics', 1);
        $this->assertDatabaseCount('clinic_staff', 1);
        $this->mock(OtpSenderService::class)->shouldReceive('sendTemporaryPassword')->once()->andReturn(false);
        $this->postJson(route('admin.clinics.store'), array_replace($payload, ['kyc_status' => 'pending']))->assertRedirect();
        $doctor = ClinicStaff::where('phone', '01099998888')->firstOrFail();
        $this->assertSame('pending', $doctor->kyc_status);
        $this->assertFalse($doctor->is_active);
    }

    public function test_edit_form_disables_controls_outside_the_operators_permissions(): void
    {
        $this->actingAs($this->operator(), 'web')->get(route('admin.clinics.edit', $this->clinic))->assertOk()
            ->assertSee('id="kyc_status" name="kyc_status" disabled', false)
            ->assertSee('id="status" name="status" disabled', false)
            ->assertDontSee('<option value="approved"', false)
            ->assertDontSee('<option value="rejected"', false)
            ->assertSee('readonly', false);
    }

    public function test_authorization_and_updates_use_the_correct_isolated_tenant_database(): void
    {
        $sharedPath = tempnam(sys_get_temp_dir(), 'clinic_auth_shared_');
        $isolatedPath = tempnam(sys_get_temp_dir(), 'clinic_auth_isolated_');
        $this->assertNotFalse($sharedPath);
        $this->assertNotFalse($isolatedPath);
        $isolatedClinic = $this->clinic->replicate(['slug', 'workspace_short_code', 'workspace_qr_token']);
        $isolatedClinic->fill([
            'name' => 'Isolated clinic', 'doctor_phone' => '01022223333',
            'app_type' => 'white_label', 'database_name' => 'isolated_auth_clinic',
        ])->save();
        $originalClinic = $this->clinic->fresh()->getAttributes();
        $originalDoctor = $this->doctor->fresh()->getAttributes();
        $originalBilling = $this->billing->fresh()->getAttributes();
        config([
            'tenancy.central_connection' => 'sqlite', 'tenancy.tenant_connection' => 'tenant',
            'tenancy.multi_database' => true, 'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.default_tenant_database' => 'shared_auth_clinic',
            'tenancy.test_database_paths' => ['shared_auth_clinic' => $sharedPath, 'isolated_auth_clinic' => $isolatedPath],
            'database.connections.tenant' => ['driver' => 'sqlite', 'database' => $sharedPath, 'prefix' => '', 'foreign_key_constraints' => true],
        ]);
        DB::purge('tenant');
        $manager = app(TenantManager::class);

        try {
            foreach ([$this->clinic, $isolatedClinic] as $clinic) {
                $manager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $manager): void {
                    $this->assertSame(0, Artisan::call('migrate', [
                        '--database' => 'tenant', '--path' => $manager->getTenantMigrationPaths(), '--force' => true,
                    ]));
                    $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'Owner', 'is_default' => true]);
                    ClinicStaff::create([
                        'clinic_id' => $clinic->id, 'role_id' => $role->id, 'name' => $clinic->doctor_name,
                        'phone' => $clinic->doctor_phone, 'staff_type' => 'doctor',
                        'password' => bcrypt('Password123!'), 'kyc_status' => 'pending', 'is_active' => false,
                    ]);
                    $this->createBilling(['clinic_id' => $clinic->id]);
                });
            }

            $payload = $this->payload([
                'doctor_phone' => $isolatedClinic->doctor_phone, 'kyc_status' => 'approved',
                'status' => 'suspended', 'ends_at' => '2027-01-31',
            ]);
            $this->actingAs($this->operator(), 'web')->putJson(route('admin.clinics.update', $isolatedClinic), $payload)->assertForbidden();
            $this->assertSame('active', $isolatedClinic->fresh()->status);
            $manager->runInDatabase($isolatedClinic->getDatabaseName(), function (): void {
                $this->assertFalse(ClinicStaff::firstOrFail()->is_active);
                $this->assertSame('2026-12-31', ClinicBilling::firstOrFail()->ends_at->toDateString());
            });

            $this->actingAs($this->operator([
                'admin.clinics.update', 'admin.doctor-kyc.approve', 'admin.clinics.toggle-status', 'admin.subscriptions.update',
            ]), 'web')->putJson(route('admin.clinics.update', $isolatedClinic), $payload)->assertRedirect();
            $this->assertSame('suspended', $isolatedClinic->fresh()->status);
            $manager->runInDatabase($isolatedClinic->getDatabaseName(), function (): void {
                $doctor = ClinicStaff::firstOrFail();
                $this->assertTrue($doctor->is_active);
                $this->assertSame('approved', $doctor->kyc_status);
                $this->assertSame('2027-01-31', ClinicBilling::firstOrFail()->ends_at->toDateString());
            });
            $manager->runInDatabase($this->clinic->getDatabaseName(), function (): void {
                $this->assertFalse(ClinicStaff::firstOrFail()->is_active);
                $this->assertSame('2026-12-31', ClinicBilling::firstOrFail()->ends_at->toDateString());
            });
            $this->assertSame('tenant', DB::getDefaultConnection());
            $this->assertSame($sharedPath, config('database.connections.tenant.database'));
            $this->assertSame($originalClinic, $this->clinic->fresh()->getAttributes());
            $this->assertSame($originalDoctor, ClinicStaff::on('sqlite')->findOrFail($this->doctor->id)->getAttributes());
            $this->assertSame($originalBilling, ClinicBilling::on('sqlite')->findOrFail($this->billing->id)->getAttributes());
        } finally {
            DB::setDefaultConnection('sqlite');
            DB::purge('tenant');
            config(['tenancy.simulate_multi_database_in_tests' => false, 'tenancy.multi_database' => false]);
            unlink($sharedPath);
            unlink($isolatedPath);
        }
    }
}

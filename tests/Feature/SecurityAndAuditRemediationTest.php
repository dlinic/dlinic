<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\Admin\MaintenanceModeService;
use App\Services\Admin\SuperAdminProfileService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityAndAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_log_is_immutable_and_enriched_with_request_context(): void
    {
        $admin = User::factory()->rootAdmin()->create();
        $this->actingAs($admin, 'web');

        $log = app(ActivityLogService::class)->log(
            clinicId: null,
            action: 'test.sensitive_action',
            description: 'Testing audit enrichment',
            subject: $admin,
            result: 'success',
            oldValues: ['status' => 'old'],
            newValues: ['status' => 'new'],
        );

        $this->assertNotNull($log->metadata['request_id'] ?? null);
        $this->assertNotNull($log->metadata['occurred_at'] ?? null);
        $this->assertSame('success', $log->metadata['result'] ?? null);
        $this->assertSame($admin->email, $log->metadata['causer_email'] ?? null);

        $this->expectException(\LogicException::class);
        $log->update(['description' => 'tampered']);
    }

    public function test_activity_log_cannot_be_deleted(): void
    {
        $log = app(ActivityLogService::class)->log(
            clinicId: null,
            action: 'test.immutable_delete',
            description: 'Cannot be deleted',
        );

        $this->expectException(\LogicException::class);
        $log->delete();
    }

    public function test_profile_and_maintenance_and_clinic_deletion_are_audited(): void
    {
        $admin = User::factory()->rootAdmin()->create(['name' => 'Before Name']);
        $this->actingAs($admin, 'web');

        app(SuperAdminProfileService::class)->update($admin, [
            'name' => 'After Name',
            'email' => $admin->email,
        ]);

        $profileLog = ActivityLog::where('action', 'admin.profile.updated')->latest('id')->first();
        $this->assertNotNull($profileLog);
        $this->assertSame('Before Name', $profileLog->old_values['name'] ?? null);
        $this->assertSame('After Name', $profileLog->new_values['name'] ?? null);
        $this->assertSame('success', $profileLog->metadata['result'] ?? null);

        app(MaintenanceModeService::class)->update([
            'mobile_maintenance_message' => 'Scheduled upgrade',
            'mobile_maintenance_bypass_ips' => '127.0.0.1',
            'mobile_maintenance_bypass_key' => 'super-secret-bypass-key-123456',
            'mobile_maintenance_end_time' => '2030-01-01 10:00',
        ], true);

        $maintLog = ActivityLog::where('action', 'platform.maintenance.updated')->latest('id')->first();
        $this->assertNotNull($maintLog);
        $this->assertTrue((bool) ($maintLog->new_values['has_bypass_key'] ?? false));
        $this->assertStringNotContainsString('super-secret-bypass-key-123456', json_encode($maintLog->toArray()));

        $clinic = Clinic::factory()->create([
            'name' => 'Delete Audit Clinic',
            'status' => 'active',
        ]);

        app(\App\Services\Admin\ClinicService::class)->deleteWithBlockers($clinic);

        $clinicLog = ActivityLog::where('action', 'clinic.deleted')->latest('id')->first();
        $this->assertNotNull($clinicLog);
        $this->assertSame((int) $clinic->id, (int) $clinicLog->clinic_id);
        $this->assertSame('Delete Audit Clinic', $clinicLog->old_values['name'] ?? null);
    }

    public function test_password_reset_returns_unified_message_and_throttles_abuse(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'existing@example.com']);

        $existingResponse = $this->post('/forgot-password', ['email' => $user->email]);
        $missingResponse = $this->post('/forgot-password', ['email' => 'missing-'.Str::random(8).'@example.com']);

        $existingResponse->assertSessionHas('status', __('passwords.generic_sent'));
        $missingResponse->assertSessionHas('status', __('passwords.generic_sent'));
        $missingResponse->assertSessionDoesntHaveErrors();

        // Trigger per-email rate limit (3/min)
        $this->post('/forgot-password', ['email' => 'existing@example.com']);
        $this->post('/forgot-password', ['email' => 'existing@example.com']);
        $throttled = $this->post('/forgot-password', ['email' => 'existing@example.com']);
        $throttled->assertSessionHasErrors('email');
    }

    public function test_admin_layout_uses_jquery_371_and_does_not_globally_load_unscoped_cdns(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/admin/app.blade.php'));
        $this->assertIsString($layout);
        $this->assertStringContainsString('jquery-3.7.1.min.js', $layout);
        $this->assertStringNotContainsString('jquery-3.2.1.min.js', $layout);
        $this->assertStringNotContainsString('cdn.ckeditor.com', $layout);
        $this->assertStringNotContainsString('cdn.datatables.net/select', $layout);
        $this->assertStringContainsString('integrity="sha384-', $layout);
        $this->assertFileExists(public_path('admin/js/jquery-3.7.1.min.js'));
        $this->assertFileDoesNotExist(public_path('admin/js/jquery-3.2.1.min.js'));
    }

    public function test_admin_permission_migration_supports_configurable_roots_and_restores_backup_on_down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('admin_role')->nullable()->index();
            $table->json('admin_permissions')->nullable();
        });

        config(['admin_permissions.initial_root_emails' => ['custom-root@example.com']]);
        $customRoot = User::factory()->create(['email' => 'custom-root@example.com', 'is_super_admin' => true]);
        $legacyOp = User::factory()->create([
            'email' => 'legacy-op@example.com',
            'is_super_admin' => true,
            'admin_role' => 'operator',
            'admin_permissions' => json_encode(['admin.packages.view']),
        ]);

        $migration = require database_path('migrations/2026_11_29_000003_replace_legacy_admin_access.php');
        $migration->up();

        $this->assertFalse(Schema::hasColumn('users', 'admin_role'));
        $this->assertTrue(\App\Support\AdminAccess::isRoot($customRoot->fresh()));
        $this->assertCount(0, $legacyOp->fresh()->roles);
        $this->assertDatabaseHas('admin_legacy_access_backups', [
            'user_id' => $legacyOp->id,
            'legacy_admin_role' => 'operator',
        ]);

        $migration->down();

        $this->assertTrue(Schema::hasColumn('users', 'admin_role'));
        $this->assertTrue(Schema::hasColumn('users', 'admin_permissions'));
        $restoredRow = DB::table('users')->where('id', $legacyOp->id)->first();
        $this->assertSame('operator', $restoredRow->admin_role);
    }

    public function test_maintenance_mode_auto_expires_and_write_lock_blocks_mutations(): void
    {
        // Future end time -> active
        app(MaintenanceModeService::class)->update([
            'mobile_maintenance_message' => 'Maintenance active',
            'mobile_maintenance_end_time' => now()->addHour()->toIso8601String(),
        ], true);
        $this->assertTrue(PlatformSetting::isMaintenanceMode());

        // Past end time -> automatically inactive
        app(MaintenanceModeService::class)->update([
            'mobile_maintenance_message' => 'Maintenance expired',
            'mobile_maintenance_ends_at' => now()->subMinute()->toIso8601String(),
        ], true);
        $this->assertFalse(PlatformSetting::isMaintenanceMode());

        // Separate migration write-lock blocks mutations with 503 while allowing GET
        $this->artisan('platform:write-lock', ['action' => 'on', '--reason' => 'schema_migration'])->assertSuccessful();
        $this->assertTrue(PlatformSetting::isWriteLocked());

        $this->get('/login')->assertStatus(200);
        $this->postJson('/api/v1/auth/login', [])->assertStatus(503)
            ->assertJsonPath('code', 'PLATFORM_WRITE_LOCKED');

        $this->artisan('platform:write-lock', ['action' => 'off'])->assertSuccessful();
        $this->assertFalse(PlatformSetting::isWriteLocked());
    }
}

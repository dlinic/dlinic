<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Admin\TelescopeRetentionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;
use Tests\TestCase;

class TelescopePruningTest extends TestCase
{
    use RefreshDatabase;

    public function test_cache_failure_after_commit_does_not_report_a_saved_policy_as_failed(): void
    {
        $calls = 0;
        Cache::shouldReceive('forget')->andReturnUsing(function () use (&$calls): bool {
            $calls++;
            if ($calls === 3) {
                throw new \RuntimeException('Simulated cache outage after commit');
            }

            return true;
        });

        app(TelescopeRetentionService::class)->update(true, 14);

        $this->assertSame(3, $calls);
        $this->assertSame(['enabled' => true, 'days' => 14], app(TelescopeRetentionService::class)->configuration(true));
    }

    public function test_cleanup_does_not_delete_when_the_policy_cannot_be_read(): void
    {
        $entry = (string) Str::uuid();
        DB::table('telescope_entries')->insert([
            'uuid' => $entry,
            'batch_id' => (string) Str::uuid(),
            'type' => 'request',
            'content' => '{}',
            'created_at' => now()->subDays(100),
        ]);
        app(TelescopeRetentionService::class)->update(true, 1);
        $failNextPolicyRead = true;
        DB::listen(function (\Illuminate\Database\Events\QueryExecuted $query) use (&$failNextPolicyRead): void {
            if ($failNextPolicyRead && str_contains($query->sql, 'platform_settings')
                && str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $failNextPolicyRead = false;
                throw new \RuntimeException('Simulated policy read failure');
            }
        });

        try {
            app(TelescopeRetentionService::class)->pruneIfEnabled();
            $this->fail('Cleanup must not proceed when its policy cannot be read.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated policy read failure', $exception->getMessage());
            $this->assertDatabaseHas('telescope_entries', ['uuid' => $entry]);
        }
    }

    public function test_cleanup_pauses_for_platform_migration_locks(): void
    {
        $entry = (string) Str::uuid();
        DB::table('telescope_entries')->insert([
            'uuid' => $entry,
            'batch_id' => (string) Str::uuid(),
            'type' => 'request',
            'content' => '{}',
            'created_at' => now()->subDays(10),
        ]);
        $service = app(TelescopeRetentionService::class);
        $service->update(true, 1);
        PlatformSetting::set('platform_write_lock', '1');
        $service->pruneIfEnabled();
        $this->assertDatabaseHas('telescope_entries', ['uuid' => $entry]);

        DB::table('platform_settings')->where('key', 'platform_write_lock')->update(['value' => '0']);
        config(['app.migration_write_lock' => true]);
        $service->pruneIfEnabled();
        $this->assertDatabaseHas('telescope_entries', ['uuid' => $entry]);

        config(['app.migration_write_lock' => false]);
        $service->pruneIfEnabled();
        $this->assertDatabaseMissing('telescope_entries', ['uuid' => $entry]);
    }

    public function test_policy_read_failure_does_not_break_the_existing_maintenance_page(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
        $failNextPolicyRead = true;
        DB::listen(function (\Illuminate\Database\Events\QueryExecuted $query) use (&$failNextPolicyRead): void {
            if ($failNextPolicyRead && in_array(TelescopeRetentionService::SETTING_KEY, $query->bindings, true)
                && str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $failNextPolicyRead = false;
                throw new \Illuminate\Database\QueryException(
                    $query->connectionName, $query->sql, $query->bindings, new \RuntimeException('Simulated policy read failure')
                );
            }
        });

        $this->actingAs($root, 'web')->get(route('admin.maintenance.index'))
            ->assertOk()
            ->assertSee(__('admin.maintenance.telescope_unavailable'))
            ->assertSee('mobile_maintenance_message')
            ->assertDontSee('name="telescope_retention_days"', false);
        $this->assertFalse($failNextPolicyRead);
    }

    public function test_retention_controls_follow_the_selected_admin_language(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
        $previousLocale = app()->getLocale();
        try {
            foreach (['ar' => 'الاحتفاظ بسجلات Telescope', 'en' => 'Telescope log retention'] as $locale => $title) {
                app()->setLocale($locale);
                $this->actingAs($root, 'web')->get(route('admin.maintenance.index'))
                    ->assertOk()
                    ->assertSee($title)
                    ->assertSee(__('admin.maintenance.telescope_days'))
                    ->assertDontSee('admin.maintenance.telescope_title');
            }
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    public function test_scheduled_cleanup_respects_the_saved_policy_and_disabled_default(): void
    {
        $this->travelTo(now()->startOfSecond());
        $old = (string) Str::uuid();
        $boundary = (string) Str::uuid();
        $recent = (string) Str::uuid();

        foreach ([$old => now()->subDays(8), $boundary => now()->subDays(7), $recent => now()->subDays(6)] as $uuid => $createdAt) {
            DB::table('telescope_entries')->insert([
                'uuid' => $uuid,
                'batch_id' => (string) Str::uuid(),
                'type' => 'request',
                'content' => '{}',
                'created_at' => $createdAt,
            ]);
            DB::table('telescope_entries_tags')->insert(['entry_uuid' => $uuid, 'tag' => 'test']);
        }

        $events = collect(Schedule::events())->filter(fn ($event) => $event->description === 'telescope-retention-cleanup');
        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()->expression);
        $event = $events->first();
        $event->run(app());
        $this->assertDatabaseHas('telescope_entries', ['uuid' => $old]);

        app(TelescopeRetentionService::class)->update(true, 7);
        $event->run(app());

        $this->assertDatabaseMissing('telescope_entries', ['uuid' => $old]);
        $this->assertDatabaseMissing('telescope_entries_tags', ['entry_uuid' => $old]);
        $this->assertDatabaseHas('telescope_entries', ['uuid' => $boundary]);
        $this->assertDatabaseHas('telescope_entries', ['uuid' => $recent]);
        $this->assertDatabaseHas('telescope_entries_tags', ['entry_uuid' => $recent]);

        // An external settings update must be read immediately, not from cache.
        DB::table('platform_settings')->where('key', TelescopeRetentionService::SETTING_KEY)
            ->update(['value' => json_encode(['enabled' => false, 'days' => 1])]);
        $event->run(app());
        $this->assertDatabaseHas('telescope_entries', ['uuid' => $recent]);

        foreach (['{invalid', '{"enabled":true,"days":0}', '{"enabled":1,"days":1}', '{"enabled":true,"days":"1"}'] as $invalidPolicy) {
            DB::table('platform_settings')->where('key', TelescopeRetentionService::SETTING_KEY)->update(['value' => $invalidPolicy]);
            $event->run(app());
            $this->assertDatabaseHas('telescope_entries', ['uuid' => $recent]);
        }
    }

    public function test_only_root_admin_can_change_retention_and_values_are_validated(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
        $this->actingAs($root, 'web')->get(route('admin.maintenance.index'))
            ->assertOk()->assertSee('telescope_retention_days');
        $service = app(TelescopeRetentionService::class);
        $revision = fn () => $service->revision($service->configuration(true));
        $this->assertSame(['enabled' => false, 'days' => 30], $service->configuration());
        PlatformSetting::set('mobile_maintenance_mode', true);
        PlatformSetting::set('mobile_maintenance_message', 'Maintenance settings stay unchanged');

        $this->post(route('admin.maintenance.telescope-retention.update'), [
            'telescope_retention_enabled' => '1', 'telescope_retention_days' => '14', 'telescope_retention_revision' => $revision(),
        ])->assertRedirect(route('admin.maintenance.index'));
        $this->assertSame(['enabled' => true, 'days' => 14], app(TelescopeRetentionService::class)->configuration());
        $this->assertTrue(PlatformSetting::isMaintenanceMode());
        $this->assertSame('Maintenance settings stay unchanged', PlatformSetting::getMaintenanceMessage());

        // Another worker may change the row without touching this process's memoized settings.
        $staleRevision = $revision();
        DB::table('platform_settings')->where('key', TelescopeRetentionService::SETTING_KEY)
            ->update(['value' => json_encode(['enabled' => false, 'days' => 21])]);
        $this->post(route('admin.maintenance.telescope-retention.update'), [
            'telescope_retention_enabled' => '1', 'telescope_retention_days' => '14', 'telescope_retention_revision' => $staleRevision,
        ])->assertSessionHasErrors('telescope_retention_revision');
        $this->assertSame(['enabled' => false, 'days' => 21], $service->configuration(true));
        $this->get(route('admin.maintenance.index'))->assertOk()
            ->assertSee('value="21"', false)
            ->assertDontSee('name="telescope_retention_enabled" value="1" checked', false);
        $this->post(route('admin.maintenance.telescope-retention.update'), [
            'telescope_retention_enabled' => '1', 'telescope_retention_days' => '14', 'telescope_retention_revision' => $revision(),
        ])->assertRedirect(route('admin.maintenance.index'));

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (['0', '3651', '1.5', 'invalid'] as $invalid) {
            $this->post(route('admin.maintenance.telescope-retention.update'), [
                'telescope_retention_enabled' => '1', 'telescope_retention_days' => $invalid, 'telescope_retention_revision' => $revision(),
            ])->assertSessionHasErrors('telescope_retention_days');
        }
        $this->assertSame(['enabled' => true, 'days' => 14], app(TelescopeRetentionService::class)->configuration());

        $operator = User::factory()->create(['is_super_admin' => true]);
        $role = AdminRole::create(['name' => 'retention-operator', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.maintenance.view', 'admin.maintenance.update']);
        $operator->assignRole($role);
        $this->actingAs($operator, 'web')->get(route('admin.maintenance.index'))
            ->assertOk()->assertDontSee('telescope_retention_days');
        $this->post(route('admin.maintenance.telescope-retention.update'), [
            'telescope_retention_enabled' => '0', 'telescope_retention_days' => '1', 'telescope_retention_revision' => $revision(),
        ])->assertForbidden();
        $this->assertSame(['enabled' => true, 'days' => 14], app(TelescopeRetentionService::class)->configuration());

        $this->actingAs($root, 'web')->post(route('admin.maintenance.telescope-retention.update'), [
            'telescope_retention_enabled' => '0', 'telescope_retention_days' => '14', 'telescope_retention_revision' => $revision(),
        ])->assertRedirect(route('admin.maintenance.index'));
        $this->assertSame(['enabled' => false, 'days' => 14], app(TelescopeRetentionService::class)->configuration());
        $this->assertTrue(PlatformSetting::isMaintenanceMode());
        $this->assertSame('Maintenance settings stay unchanged', PlatformSetting::getMaintenanceMessage());
    }
}

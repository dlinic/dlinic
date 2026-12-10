<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\EnsureAdminPermission;
use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\User;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\Admin\SuperAdminManagementService;
use App\Support\AdminAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TemporaryMysqlDatabases;
use Tests\TestCase;

class AdminSpatiePermissionsTest extends TestCase
{
    use RefreshDatabase;
    use TemporaryMysqlDatabases;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    /**
     * Root accounts come only from ADMIN_INITIAL_ROOT_EMAILS (no hard-coded fallback),
     * so tests configure their own.
     *
     * @return array<int, string>
     */
    private function configuredRootEmails(): array
    {
        $emails = ['root-one@example.test', 'root-two@example.test'];
        config(['admin_permissions.initial_root_emails' => $emails]);

        return $emails;
    }

    private function operator(array $permissions = []): User
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        if ($permissions !== []) {
            $role = AdminRole::create(['name' => 'operator-'.$user->id, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);
            $user->assignRole($role);
        }

        return $user;
    }

    public function test_fresh_schema_has_isolated_spatie_tables_and_no_legacy_user_columns(): void
    {
        foreach (config('permission.table_names') as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->assertFalse(Schema::hasColumn('users', 'admin_role'));
        $this->assertFalse(Schema::hasColumn('users', 'admin_permissions'));
        $this->assertTrue(Schema::hasColumn('users', 'two_factor_secret'));
        $this->assertTrue(Schema::hasTable('permissions'));
        $this->assertTrue(Schema::hasTable('roles'));
    }

    public function test_every_authenticated_panel_route_is_mapped_and_unknown_routes_fail_closed(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->getName() ?? '', 'admin.')
                || ! in_array('super.admin', $route->middleware(), true)) {
                continue;
            }
            $this->assertContains('admin.permission', $route->middleware(), $route->getName());
            $this->assertTrue(AdminAccess::personalRoute($route->getName())
                || AdminAccess::permissionForRoute($route->getName()) !== null, $route->getName());
        }
        $root = User::factory()->rootAdmin()->create();
        $this->assertFalse(AdminAccess::routeAllowed($root, 'admin.unmapped-operation'));
        Route::get('/test-unmapped-panel-operation', fn () => 'unsafe')
            ->middleware(['web', 'auth:web', 'super.admin', EnsureAdminPermission::class])->name('admin.unmapped-operation');
        $this->actingAs($root, 'web')->get('/test-unmapped-panel-operation')->assertForbidden();
    }

    public function test_view_permission_does_not_allow_write_routes_or_expose_write_controls(): void
    {
        $user = $this->operator(['admin.packages.view']);
        $this->actingAs($user, 'web')->get(route('admin.packages.index'))->assertOk()
            ->assertDontSee('href="'.route('admin.packages.create').'"', false);
        $this->get(route('admin.packages.create'))->assertForbidden();
        $this->postJson(route('admin.packages.store'), [])->assertForbidden();
        $this->assertTrue(Gate::forUser($user)->allows('admin.packages.view'));
        $this->assertFalse(Gate::forUser($user)->allows('admin.packages.create'));
    }

    public function test_all_catalog_operations_are_checked_by_the_server_middleware(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $unassigned = $this->operator();
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! isset(config('admin_permissions.routes')[$name ?? ''])) {
                continue;
            }
            $actions = config('admin_permissions.action_routes')[$name] ?? [];
            $payloads = $actions ? array_map(fn ($action) => ['action' => $action], array_keys($actions)) : [[]];
            foreach ($payloads as $payload) {
                foreach ([$root, $unassigned] as $user) {
                    $request = \Illuminate\Http\Request::create('/', 'POST', $payload);
                    $request->setRouteResolver(fn () => $route);
                    $request->setUserResolver(fn ($guard = null) => $user);
                    try {
                        $response = (new EnsureAdminPermission)->handle($request, fn () => response('', 204));
                        $this->assertTrue($user->is($root), $name);
                        $this->assertSame(204, $response->getStatusCode());
                    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                        $this->assertTrue($user->is($unassigned), $name);
                        $this->assertSame(403, $e->getStatusCode());
                    }
                    $checked++;
                }
            }
        }
        $this->assertGreaterThan(250, $checked);
    }

    public function test_action_permissions_do_not_allow_other_actions_on_the_same_endpoint(): void
    {
        $user = $this->operator(['admin.moderation.approve', 'admin.account-deletion-requests.hold']);
        foreach ([
            ['admin.moderation.update-status', 'approve', true],
            ['admin.moderation.update-status', 'ban', false],
            ['admin.moderation.update-status', 'delete', false],
            ['admin.account-deletion-requests.update', 'hold', true],
            ['admin.account-deletion-requests.update', 'complete', false],
            ['admin.account-deletion-requests.update', 'reject', false],
        ] as [$name, $action, $allowed]) {
            $request = \Illuminate\Http\Request::create('/', 'POST', ['action' => $action]);
            $request->setRouteResolver(fn () => Route::getRoutes()->getByName($name));
            $request->setUserResolver(fn ($guard = null) => $user);
            $this->assertSame($allowed, AdminAccess::requestAllowed($request), $name.':'.$action);
        }
    }

    public function test_multiple_roles_are_combined_but_direct_permissions_do_not_grant_panel_access(): void
    {
        $user = $this->operator(['admin.packages.view']);
        $second = AdminRole::create(['name' => 'second', 'guard_name' => 'web']);
        $second->syncPermissions(['admin.features.view']);
        $user->assignRole($second);
        $user->givePermissionTo('admin.platform-payment.update');
        $this->assertTrue(AdminAccess::allows($user, 'admin.features.view'));
        $this->assertTrue(AdminAccess::allows($user, 'admin.packages.view'));
        $this->assertFalse(AdminAccess::allows($user, 'admin.platform-payment.update'));
        $this->assertFalse(Gate::forUser($user)->allows('admin.platform-payment.update'));
        $this->actingAs($user, 'web')->postJson(route('admin.platform-payment.update'))->assertForbidden();
    }

    public function test_flag_only_accounts_get_a_neutral_landing_and_suspended_or_non_admin_users_are_denied(): void
    {
        $user = $this->operator();
        $this->assertSame('admin.access', AdminAccess::landingRoute($user));
        $this->actingAs($user, 'web')->get(route('admin.access'))->assertOk()->assertSee(__('admin.access.no_roles'));
        $this->get(route('admin.dashboard'))->assertForbidden();
        $root = User::factory()->rootAdmin()->create(['is_suspended' => true]);
        $this->actingAs($root, 'web')->getJson(route('admin.admins.index'))->assertForbidden();
        $root->forceFill(['is_suspended' => false, 'is_super_admin' => false])->save();
        $this->assertFalse(Gate::forUser($root)->allows('admin.admins.view'));
    }

    public function test_role_management_is_root_only_and_root_role_cannot_be_modified_or_deleted(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $rootRole = AdminRole::findByName(AdminAccess::ROOT_ROLE, 'web');
        $this->actingAs($root, 'web')->get(route('admin.roles.index'))->assertOk()->assertSee(__('admin.roles.full_access_protected'));
        $this->get(route('admin.roles.create'))->assertOk();
        $this->put(route('admin.roles.update', $rootRole), ['name' => 'hacked'])->assertForbidden();
        $this->delete(route('admin.roles.destroy', $rootRole))->assertForbidden();
        $operator = $this->operator(['admin.roles.view', 'admin.admins.view']);
        $this->actingAs($operator, 'web')->get(route('admin.roles.index'))->assertForbidden();
        $this->get(route('admin.admins.index'))->assertForbidden();
    }

    public function test_roles_can_be_created_updated_cleared_and_deleted_without_stale_grants(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $this->actingAs($root, 'web')->post(route('admin.roles.store'), [
            'name' => 'قراءة الباقات', 'permissions' => ['admin.packages.view'],
        ])->assertRedirect(route('admin.roles.index'));
        $role = AdminRole::findByName('قراءة الباقات', 'web');
        $this->get(route('admin.roles.edit', $role))->assertOk();
        $user = $this->operator();
        $user->assignRole($role);
        $this->actingAs($user, 'web')->get(route('admin.packages.index'))->assertOk();
        $this->actingAs($root, 'web')->put(route('admin.roles.update', $role), [
            'name' => 'قراءة الميزات', 'permissions' => ['admin.features.view'],
        ])->assertRedirect();
        $this->actingAs($user->fresh(), 'web')->get(route('admin.packages.index'))->assertForbidden();
        $this->get(route('admin.features.index'))->assertOk();
        $this->actingAs($root, 'web')->delete(route('admin.roles.destroy', $role))->assertSessionHasErrors('role');
        $this->put(route('admin.roles.update', $role), ['name' => 'فارغ', 'permissions' => ''])->assertRedirect();
        $this->assertCount(0, $role->fresh()->permissions);
        $user->syncRoles([]);
        $this->delete(route('admin.roles.destroy', $role))->assertRedirect();
        $this->assertDatabaseMissing('admin_roles', ['id' => $role->id]);
    }

    public function test_sensitive_permissions_cannot_be_delegated_through_a_custom_role(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $this->actingAs($root, 'web')->post(route('admin.roles.store'), [
            'name' => 'escalation', 'permissions' => ['admin.admins.create'],
        ])->assertSessionHasErrors('permissions.0');
    }

    public function test_initial_setup_only_assigns_the_two_requested_accounts_and_catalog_sync_preserves_roles(): void
    {
        $roots = collect($this->configuredRootEmails())->map(fn ($email) =>
            User::factory()->create(['email' => $email, 'is_super_admin' => true]));
        $other = $this->operator(['admin.packages.view']);
        app(AdminPermissionSetupService::class)->initialize();
        foreach ($roots as $user) {
            $this->assertTrue(AdminAccess::isRoot($user->fresh()));
        }
        $this->assertCount(0, $other->fresh()->roles);
        $custom = AdminRole::create(['name' => 'custom', 'guard_name' => 'web']);
        $custom->syncPermissions(['admin.features.view']);
        $other->assignRole($custom);
        app(AdminPermissionSetupService::class)->syncCatalog();
        $this->assertTrue($other->fresh()->hasRole($custom));
        $this->artisan('admin:permissions-setup', ['--initialize' => true])->assertFailed();
    }

    public function test_failed_legacy_transition_keeps_columns_and_assignments_then_success_drops_them(): void
    {
        $this->configuredRootEmails();
        Schema::table('users', function (Blueprint $table): void {
            $table->string('admin_role')->nullable()->index();
            $table->json('admin_permissions')->nullable();
        });
        $this->reopenTransactionAfterSchemaChange();
        $other = $this->operator(['admin.packages.view']);
        $migration = require database_path('migrations/2026_11_29_000003_replace_legacy_admin_access.php');
        // The snapshot creates its backup table on first use (a schema change); create it here first
        // so the migration's own run stays inside the test transaction. The snapshot is idempotent.
        app(AdminPermissionSetupService::class)->snapshotLegacyAssignments();
        $this->reopenTransactionAfterSchemaChange();
        try {
            $migration->up();
            $this->fail('Missing root accounts must stop the transition.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('must exist', $e->getMessage());
        }
        $this->assertTrue(Schema::hasColumn('users', 'admin_role'));
        $this->assertTrue(AdminAccess::allows($other->fresh(), 'admin.packages.view'));
        foreach ($this->configuredRootEmails() as $email) {
            User::factory()->create(['email' => $email, 'is_super_admin' => true]);
        }
        $migration->up();
        $this->reopenTransactionAfterSchemaChange();
        $this->assertFalse(Schema::hasColumn('users', 'admin_role'));
        $this->assertFalse(Schema::hasColumn('users', 'admin_permissions'));
        $this->assertCount(0, $other->fresh()->roles);
    }

    public function test_admin_authorization_and_pivots_stay_central_after_switching_default_connection(): void
    {
        $user = $this->operator(['admin.packages.view']);
        config(['tenancy.simulate_multi_database_in_tests' => true,
            'database.connections.admin_isolation_test' => $this->temporaryMysqlConnection($this->createTemporaryMysqlDatabase('admin_isolation'))]);
        DB::setDefaultConnection('admin_isolation_test');
        try {
            $this->assertTrue(AdminAccess::allows($user->fresh(), 'admin.packages.view'));
            $this->assertSame('mysql', (new AdminRole)->getConnectionName());
            $this->assertSame('mysql', (new AdminPermission)->getConnectionName());
            $this->assertFalse(Schema::connection('admin_isolation_test')->hasTable('admin_roles'));
            $this->assertFalse(Schema::connection('admin_isolation_test')->hasTable('admin_model_has_roles'));
        } finally {
            DB::setDefaultConnection('mysql');
            DB::purge('admin_isolation_test');
            config(['tenancy.simulate_multi_database_in_tests' => false]);
        }
    }

    public function test_restricted_dashboard_does_not_query_or_render_financial_or_activity_data(): void
    {
        $user = $this->operator(['admin.dashboard.view', 'admin.packages.view']);
        DB::enableQueryLog();
        $this->actingAs($user, 'web')->get(route('admin.dashboard'))->assertOk();
        $queries = implode(' ', array_column(DB::getQueryLog(), 'query'));
        DB::disableQueryLog();
        $this->assertStringNotContainsString('clinic_billing', $queries);
        $this->assertStringNotContainsString('activity_logs', $queries);
    }

    public function test_initialization_and_admin_role_changes_preserve_mobile_roles_and_permissions(): void
    {
        $mobileRoleId = DB::table('roles')->insertGetId(['name' => 'super_admin', 'clinic_id' => null, 'is_default' => false]);
        $mobilePermissionId = DB::table('permissions')->insertGetId(['key' => 'admin.packages.view', 'name' => 'Mobile permission', 'is_active' => true]);
        DB::table('role_permission')->insert(['role_id' => $mobileRoleId, 'permission_id' => $mobilePermissionId]);
        $before = [];
        foreach (['roles', 'permissions', 'role_permission'] as $table) {
            $before[$table] = DB::table($table)->get()->toJson();
        }
        foreach ($this->configuredRootEmails() as $email) {
            User::factory()->create(['email' => $email, 'is_super_admin' => true]);
        }
        app(AdminPermissionSetupService::class)->initialize();
        $role = AdminRole::create(['name' => 'mobile-independent', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.packages.view']);
        $role->syncPermissions([]);
        $role->delete();
        foreach ($before as $table => $snapshot) {
            $this->assertSame($snapshot, DB::table($table)->get()->toJson(), $table);
        }
        $mobileRole = \Modules\Clinic\Models\Role::withoutGlobalScopes()->findOrFail($mobileRoleId);
        $this->assertSame(['admin.packages.view'], $mobileRole->permissions()->pluck('key')->all());
    }

    public function test_generic_profile_delete_cannot_bypass_panel_account_safeguards(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $this->actingAs($root, 'web')->delete(route('profile.destroy'), ['password' => 'password'])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $root->id]);
    }
}

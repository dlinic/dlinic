<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminNotificationMysqlTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mysql') {
            $this->markTestSkipped('Requires the isolated tests/Support/phpunit.mysql-concurrency.xml schema.');
        }
        if (! str_starts_with((string) getenv('DB_DATABASE'), 'dlinic_booking_race_test_')) {
            throw new \RuntimeException('Refusing notification fixtures outside an isolated test schema.');
        }
        parent::setUp();
        $this->assertStringContainsString('ONLY_FULL_GROUP_BY', DB::selectOne('SELECT @@SESSION.sql_mode AS modes')->modes);
    }

    public function test_strict_mysql_notification_stats_keep_permission_scoping_and_recent_ordering(): void
    {
        $root = User::factory()->rootAdmin()->create();
        $operator = User::factory()->create(['is_super_admin' => true]);
        $role = AdminRole::create(['name' => 'notification-stats-operator', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.clinics.view']);
        $operator->assignRole($role);
        $service = app(AdminNotificationService::class);

        $this->assertSame(['total' => 0, 'unread' => 0, 'clinics' => 0, 'apps' => 0, 'subscriptions' => 0], $service->getStats($root));
        $add = static function (User $user, string $type, string $date, bool $read = false, ?string $permission = null): string {
            $id = (string) Str::uuid();
            $data = ['type' => $type, 'title' => 'Isolated notification fixture'];
            if ($permission !== null) {
                $data['required_permission'] = $permission;
            }
            $user->notifications()->create(['id' => $id, 'type' => 'isolated-audit', 'data' => $data,
                'read_at' => $read ? $date : null, 'created_at' => $date, 'updated_at' => $date]);

            return $id;
        };
        $add($root, 'clinic_created', '2026-01-01 00:00:00');
        $add($root, 'clinic_app_build', '2026-02-01 00:00:00', true);
        $subscription = $add($root, 'subscription_alert', '2026-03-01 00:00:00');
        $latest = $add($root, 'unknown_type', '2026-04-01 00:00:00');
        $allowed = $add($operator, 'clinic_created', '2026-01-01 00:00:00');
        $add($operator, 'clinic_created', '2026-02-01 00:00:00', true, 'admin.packages.view');
        $add($operator, 'subscription_alert', '2026-03-01 00:00:00');
        $add($operator, 'general', '2026-04-01 00:00:00');

        $this->assertSame(['total' => 4, 'unread' => 3, 'clinics' => 1, 'apps' => 1, 'subscriptions' => 1], $service->getStats($root));
        $this->assertSame(['total' => 1, 'unread' => 1, 'clinics' => 1, 'apps' => 0, 'subscriptions' => 0], $service->getStats($operator));
        $this->assertSame([$latest, $subscription], $service->getRecent($root, 2)->pluck('id')->all());
        $this->assertSame([$allowed], $service->getPaginated($operator)->getCollection()->pluck('id')->all());
        $this->assertSame(3, $service->getUnreadCount($root));
        $this->assertSame(1, $service->getUnreadCount($operator));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor = User::factory()->create(['is_super_admin' => true]);
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_super_admin_management_routes_delegate_create_update_and_delete_operations(): void
    {
        $this->actingAs($this->actor, 'web')
            ->get(route('admin.admins.index'))
            ->assertOk();

        $this->actingAs($this->actor, 'web')
            ->post(route('admin.admins.store'), [
                'name' => 'مدير المنصة',
                'email' => 'platform.manager@example.test',
                'phone' => '01012345678',
                'password' => 'OldPass123!',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $managedAdmin = User::where('email', 'platform.manager@example.test')->firstOrFail();
        $this->assertTrue($managedAdmin->is_super_admin);
        $this->assertTrue(Hash::check('OldPass123!', $managedAdmin->password));

        $this->actingAs($this->actor, 'web')
            ->put(route('admin.admins.update', $managedAdmin), [
                'name' => 'مدير المنصة المحدث',
                'email' => 'platform.manager@example.test',
                'phone' => '01012345678',
                'password' => 'NewPass123!',
                'old_password' => 'OldPass123!',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $managedAdmin->refresh();
        $this->assertSame('مدير المنصة المحدث', $managedAdmin->name);
        $this->assertTrue(Hash::check('NewPass123!', $managedAdmin->password));

        $this->actingAs($this->actor, 'web')
            ->delete(route('admin.admins.destroy', $managedAdmin))
            ->assertRedirect(route('admin.admins.index'));

        $this->assertDatabaseMissing('users', ['id' => $managedAdmin->id]);
    }
}

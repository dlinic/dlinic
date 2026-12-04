<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\Admin\SuperAdminManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SuperAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);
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
                'suspended' => '1',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $managedAdmin->refresh();
        $this->assertSame('مدير المنصة المحدث', $managedAdmin->name);
        $this->assertTrue($managedAdmin->is_suspended);
        $this->assertTrue(Hash::check('NewPass123!', $managedAdmin->password));

        $this->actingAs($this->actor, 'web')
            ->delete(route('admin.admins.destroy', $managedAdmin))
            ->assertRedirect(route('admin.admins.index'));

        $this->assertDatabaseMissing('users', ['id' => $managedAdmin->id]);
    }

    public function test_non_super_admin_users_cannot_be_edited_updated_or_deleted_via_admin_management(): void
    {
        $nonAdmin = User::factory()->create([
            'name' => 'موظف دعم',
            'email' => 'support@example.test',
            'phone' => '01055554444',
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $this->actingAs($this->actor, 'web')
            ->get(route('admin.admins.edit', $nonAdmin))
            ->assertNotFound();

        $this->actingAs($this->actor, 'web')
            ->put(route('admin.admins.update', $nonAdmin), [
                'name' => 'اختراق',
                'email' => 'hacked@example.test',
                'phone' => '01055554444',
            ])
            ->assertNotFound();

        $nonAdmin->refresh();
        $this->assertSame('موظف دعم', $nonAdmin->name);
        $this->assertSame('support@example.test', $nonAdmin->email);

        $this->actingAs($this->actor, 'web')
            ->delete(route('admin.admins.destroy', $nonAdmin))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $nonAdmin->id]);
    }

    public function test_duplicate_phone_is_rejected_after_normalization(): void
    {
        User::factory()->create(['phone' => '01012345678']);
        $this->actingAs($this->actor, 'web')->post(route('admin.admins.store'), [
            'name' => 'Another admin', 'email' => 'new@example.test',
            'phone' => '+20 10 1234 5678', 'password' => 'Password123!',
        ])->assertSessionHasErrors('phone');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_super_admin_cannot_delete_self_even_when_other_super_admins_exist(): void
    {
        $otherAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $response = $this->actingAs($this->actor, 'web')
            ->delete(route('admin.admins.destroy', $this->actor));

        $response->assertRedirect(route('admin.admins.index'));
        $response->assertSessionHasErrors('admin');

        $this->assertDatabaseHas('users', ['id' => $this->actor->id]);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_cannot_delete_last_remaining_or_last_active_super_admin(): void
    {
        $service = app(SuperAdminManagementService::class);

        try {
            $service->delete($this->actor, $this->actor);
            $this->fail('Expected ValidationException when deleting the only super admin.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('admin', $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $this->actor->id]);

        $suspendedAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);

        try {
            $service->delete($this->actor, $this->actor);
            $this->fail('Expected ValidationException when deleting the last active super admin.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('admin', $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $this->actor->id]);

        // Deleting a suspended super admin is allowed while another active super admin remains.
        $this->actingAs($this->actor, 'web')
            ->delete(route('admin.admins.destroy', $suspendedAdmin))
            ->assertRedirect(route('admin.admins.index'));

        $this->assertDatabaseMissing('users', ['id' => $suspendedAdmin->id]);
    }

    public function test_super_admin_cannot_suspend_self_or_last_active_super_admin(): void
    {
        $otherAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $this->actingAs($this->actor, 'web')
            ->from(route('admin.admins.edit', $this->actor))
            ->put(route('admin.admins.update', $this->actor), [
                'name' => $this->actor->name,
                'email' => $this->actor->email,
                'phone' => $this->actor->phone,
                'suspended' => '1',
            ])
            ->assertRedirect(route('admin.admins.edit', $this->actor))
            ->assertSessionHasErrors('suspended');

        $this->assertFalse($this->actor->fresh()->is_suspended);

        // Suspend the other admin so $this->actor becomes the last active super admin.
        $this->actingAs($this->actor, 'web')
            ->put(route('admin.admins.update', $otherAdmin), [
                'name' => $otherAdmin->name,
                'email' => $otherAdmin->email,
                'phone' => $otherAdmin->phone,
                'suspend' => '1',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $this->assertTrue($otherAdmin->fresh()->is_suspended);

        $service = app(SuperAdminManagementService::class);
        try {
            $service->update($this->actor, [
                'name' => $this->actor->name,
                'email' => $this->actor->email,
                'phone' => $this->actor->phone,
                'suspended' => true,
            ]);
            $this->fail('Expected ValidationException when suspending the last active super admin.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('suspended', $e->errors());
        }

        $this->assertFalse($this->actor->fresh()->is_suspended);
    }

    public function test_user_model_blocks_mass_assignment_of_privileged_attributes(): void
    {
        $user = User::create([
            'name' => 'Attacker',
            'email' => 'attacker@example.test',
            'phone' => '01099998888',
            'password' => Hash::make('StrongPass123!'),
            'is_super_admin' => true,
            'is_suspended' => true,
            'suspended' => true,
            'suspend' => true,
        ]);

        $user->refresh();
        $this->assertFalse($user->is_super_admin);
        $this->assertFalse($user->is_suspended);

        $user->update([
            'is_super_admin' => true,
            'is_suspended' => true,
            'suspended' => true,
            'suspend' => true,
        ]);

        $user->refresh();
        $this->assertFalse($user->is_super_admin);
        $this->assertFalse($user->is_suspended);
    }

    public function test_index_view_hides_delete_button_for_authenticated_super_admin(): void
    {
        $otherAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $response = $this->actingAs($this->actor, 'web')
            ->get(route('admin.admins.index'));

        $response->assertOk();
        $response->assertSee('action="' . route('admin.admins.destroy', $otherAdmin) . '"', false);
        $response->assertDontSee('action="' . route('admin.admins.destroy', $this->actor) . '"', false);
    }
}

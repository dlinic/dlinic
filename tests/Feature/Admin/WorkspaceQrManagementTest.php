<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceQrManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $workspaceClinic;

    protected Clinic $suspendedWorkspaceClinic;

    protected Clinic $whiteLabelClinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        // Active Workspace Clinic
        $this->workspaceClinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. هاني عادل',
            'doctor_phone' => '01012345678',
            'name' => 'عيادة هاني التخصصية',
            'primary_color' => '#123456',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => \Illuminate\Support\Str::random(48),
        ]);

        // Suspended Workspace Clinic
        $this->suspendedWorkspaceClinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. سمير صبري',
            'doctor_phone' => '01022334455',
            'name' => 'عيادة سمير التخصصية',
            'primary_color' => '#123456',
            'app_type' => 'workspace',
            'status' => 'suspended',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => \Illuminate\Support\Str::random(48),
        ]);

        // White-label Clinic
        $this->whiteLabelClinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. رامي سعيد',
            'doctor_phone' => '01199887766',
            'name' => 'عيادة رامي للأطفال',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    /**
     * Test admin can regenerate workspace QR token and short code for active workspace clinic.
     */
    public function test_admin_can_regenerate_workspace_qr_token(): void
    {
        // First check short code is generated on setup (boot)
        $this->assertNotEmpty($this->workspaceClinic->workspace_short_code);
        $this->assertEquals(6, strlen($this->workspaceClinic->workspace_short_code));

        $oldToken = $this->workspaceClinic->workspace_qr_token;
        $oldCode = $this->workspaceClinic->workspace_short_code;

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.regenerate-qr-token', $this->workspaceClinic));

        $response->assertRedirect();

        $this->workspaceClinic->refresh();
        $newToken = $this->workspaceClinic->workspace_qr_token;
        $newCode = $this->workspaceClinic->workspace_short_code;

        $this->assertNotEquals($oldToken, $newToken);
        $this->assertEquals(48, strlen($newToken));

        $this->assertNotEquals($oldCode, $newCode);
        $this->assertEquals(6, strlen($newCode));
    }

    /**
     * Test admin cannot regenerate workspace QR token for suspended workspace clinic.
     */
    public function test_admin_cannot_regenerate_qr_token_for_suspended_clinic(): void
    {
        $oldToken = $this->suspendedWorkspaceClinic->workspace_qr_token;

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.regenerate-qr-token', $this->suspendedWorkspaceClinic));

        $response->assertRedirect();

        $this->suspendedWorkspaceClinic->refresh();
        $this->assertEquals($oldToken, $this->suspendedWorkspaceClinic->workspace_qr_token);
    }

    /**
     * Test admin cannot regenerate workspace QR token for a white-label clinic.
     */
    public function test_admin_cannot_regenerate_qr_token_for_white_label_clinic(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.regenerate-qr-token', $this->whiteLabelClinic));

        $response->assertRedirect();

        $this->whiteLabelClinic->refresh();
        $this->assertNull($this->whiteLabelClinic->workspace_qr_token);
    }

    /**
     * Test workspace service resolves clinic by token or by short code.
     */
    public function test_workspace_service_resolves_clinic_by_token_and_short_code(): void
    {
        $service = app(\App\Services\Admin\WorkspaceService::class);

        // Resolve by Token
        $resolvedByToken = $service->resolveQrToken($this->workspaceClinic->workspace_qr_token);
        $this->assertEquals($this->workspaceClinic->id, $resolvedByToken->id);

        // Resolve by Short Code (Case-insensitive)
        $resolvedByCode = $service->resolveQrToken(strtolower($this->workspaceClinic->workspace_short_code));
        $this->assertEquals($this->workspaceClinic->id, $resolvedByCode->id);
    }

    /**
     * Test admin can update workspace short code with a custom valid value.
     */
    public function test_admin_can_update_workspace_short_code_successfully(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.update-short-code', $this->workspaceClinic), [
                'workspace_short_code' => 'ayada-amal #742',
            ]);

        $response->assertRedirect();
        $this->workspaceClinic->refresh();
        $this->assertEquals('AYADA-AMAL #742', $this->workspaceClinic->workspace_short_code);
        $this->assertSame($this->workspaceClinic->id, app(\Modules\Clinic\Services\WorkspaceService::class)->resolveQrToken('ayada-amal #742')->id);
    }

    public function test_legacy_lowercase_short_codes_resolve_and_cannot_be_reused_in_uppercase(): void
    {
        $this->workspaceClinic->update(['workspace_short_code' => 'legacy-clinic']);
        $service = app(\Modules\Clinic\Services\WorkspaceService::class);
        $this->assertSame($this->workspaceClinic->id, $service->resolveQrToken('LEGACY-CLINIC')->id);
        $other = Clinic::factory()->create(['user_id' => $this->admin->id, 'app_type' => 'workspace']);
        $this->actingAs($this->admin)->post(route('admin.clinics.update-short-code', $other), [
            'workspace_short_code' => 'LEGACY-CLINIC',
        ])->assertSessionHasErrors('workspace_short_code');
    }

    /**
     * Test admin cannot update workspace short code with duplicate value.
     */
    public function test_admin_cannot_update_workspace_short_code_with_duplicate(): void
    {
        // Seed another workspace clinic
        $otherClinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->workspaceClinic->specialty_id,
            'name' => 'Other Clinic',
            'app_type' => 'workspace',
            'status' => 'active',
            'doctor_name' => 'Dr. Other',
            'doctor_phone' => '01211111111',
            'doctor_email' => 'other@clinic.com',
            'primary_color' => '#123456',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_short_code' => 'AMAL-99',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.update-short-code', $this->workspaceClinic), [
                'workspace_short_code' => 'AMAL-99',
            ]);

        $response->assertSessionHasErrors('workspace_short_code');
        $this->workspaceClinic->refresh();
        $this->assertNotEquals('AMAL-99', $this->workspaceClinic->workspace_short_code);
    }

    /**
     * Test admin cannot update workspace short code with invalid characters.
     */
    public function test_admin_cannot_update_workspace_short_code_with_invalid_chars(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.update-short-code', $this->workspaceClinic), [
                'workspace_short_code' => 'amal@742!',
            ]);

        $response->assertSessionHasErrors('workspace_short_code');
        $this->workspaceClinic->refresh();
        $this->assertNotEquals('amal@742!', $this->workspaceClinic->workspace_short_code);
    }
}

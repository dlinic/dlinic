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

        $this->admin = User::factory()->create();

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
     * Test admin can regenerate workspace QR token for active workspace clinic.
     */
    public function test_admin_can_regenerate_workspace_qr_token(): void
    {
        $oldToken = $this->workspaceClinic->workspace_qr_token;

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.regenerate-qr-token', $this->workspaceClinic));

        $response->assertRedirect();

        $this->workspaceClinic->refresh();
        $newToken = $this->workspaceClinic->workspace_qr_token;

        $this->assertNotEquals($oldToken, $newToken);
        $this->assertEquals(48, strlen($newToken));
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
}

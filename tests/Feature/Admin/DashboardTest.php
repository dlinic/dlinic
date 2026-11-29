<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Clinic $clinic;
    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $specialty = Specialty::create([
            'name' => 'Ø·Ø¨ Ø§Ù„Ø£Ø·ÙØ§Ù„',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'Ø§Ù„Ø¨Ø§Ù‚Ø© Ø§Ù„ÙØ¶ÙŠØ©',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'Ø¯. Ø­Ø³Ø§Ù… Ø­Ø³Ù†',
            'doctor_phone' => '01011223344',
            'name' => 'Ø¹ÙŠØ§Ø¯Ø© Ø­Ø³Ø§Ù… Ø§Ù„ØªØ®ØµØµÙŠØ©',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+6 months')),
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500.00,
            'net_amount' => 500.00,
            'gross_amount' => 500.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'auto_renew' => true,
            'payment_status' => 'paid',
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_admin_can_access_dashboard_and_see_stats(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('stats');
    }

    public function test_failed_login_throttle_does_not_permanently_suspend_super_admin(): void
    {
        $key = 'admin-login:'.strtolower($this->admin->email).'|127.0.0.1';
        RateLimiter::hit($key, 300);
        RateLimiter::hit($key, 300);
        RateLimiter::hit($key, 300);
        RateLimiter::hit($key, 300);
        RateLimiter::hit($key, 300);

        $this->from(route('admin.login'))
            ->post(route('admin.post.login'), ['login' => $this->admin->email, 'password' => 'wrong'])
            ->assertRedirect(route('admin.login'));

        $this->assertFalse((bool) $this->admin->fresh()->is_suspended);
        RateLimiter::clear($key);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\AdminRole;
use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\Admin\TurnUsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\TestCase;

class TurnUsageScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        config([
            'services.webrtc.cloudflare_account_id' => 'acc123',
            'services.webrtc.cloudflare_analytics_token' => 'analytics-token',
            'services.webrtc.turn_free_gb' => 1000,
            'services.webrtc.turn_price_per_gb' => 0.05,
        ]);
    }

    public function test_the_month_total_and_each_doctors_share_come_from_cloudflare(): void
    {
        $clinic = Clinic::create([
            'specialty_id' => Specialty::create(['name' => 'باطنة', 'is_active' => true])->id,
            'doctor_name' => 'د. منى التجربة', 'doctor_phone' => '01000000001', 'name' => 'عيادة التجربة',
            'primary_color' => '#0f766e', 'status' => 'active',
        ]);
        Http::fake(['api.cloudflare.com/*' => Http::response(['data' => ['viewer' => ['accounts' => [[
            'byTag' => [
                ['dimensions' => ['customIdentifier' => TurnUsageService::tagFor($clinic->id, 10)], 'sum' => ['egressBytes' => 1_200_000_000_000, 'ingressBytes' => 5_000_000]],
                ['dimensions' => ['customIdentifier' => ''], 'sum' => ['egressBytes' => 300_000_000_000, 'ingressBytes' => 0]],
            ],
            'byHour' => [
                ['dimensions' => ['datetimeHour' => now()->startOfMonth()->addHours(12)->toIso8601String()], 'sum' => ['egressBytes' => 1_500_000_000_000]],
            ],
        ]]]]])]);

        $response = $this->actingAs(User::factory()->rootAdmin()->create(['is_super_admin' => true]))
            ->get(route('admin.turn-usage.index'))
            ->assertOk()
            ->assertSee('د. منى التجربة')
            ->assertSee('عيادة التجربة')
            ->assertSee('1,500 GB')     // month total
            ->assertSee('$25.00')       // 500 GB over the free 1000 × $0.05
            ->assertSee('$20.00');      // the doctor's 80% share of it

        $this->assertStringContainsString(__('admin.turn_usage.untagged'), $response->getContent());
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer analytics-token')
            && $r['variables']['account'] === 'acc123'
            && str_contains($r['query'], 'callsTurnUsageAdaptiveGroups'));
    }

    public function test_without_cloudflare_keys_the_page_explains_what_to_add(): void
    {
        config(['services.webrtc.cloudflare_account_id' => null]);
        Http::fake();

        $this->actingAs(User::factory()->rootAdmin()->create(['is_super_admin' => true]))
            ->get(route('admin.turn-usage.index'))
            ->assertOk()
            ->assertSee('id="turn-usage-not-configured"', false);
        Http::assertNothingSent();
    }

    public function test_only_admins_with_the_permission_can_open_it(): void
    {
        app(AdminPermissionSetupService::class)->syncCatalog();
        Http::fake(['api.cloudflare.com/*' => Http::response(['data' => ['viewer' => ['accounts' => [['byTag' => [], 'byHour' => []]]]]])]);

        $without = User::factory()->create(['is_super_admin' => true]);
        $other = AdminRole::create(['name' => 'sms-only', 'guard_name' => 'web']);
        $other->syncPermissions(['admin.sms-monitor.view']);
        $without->assignRole($other);
        $this->actingAs($without)->get(route('admin.turn-usage.index'))->assertForbidden();

        $with = User::factory()->create(['is_super_admin' => true]);
        $role = AdminRole::create(['name' => 'turn-viewer', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.turn-usage.view']);
        $with->assignRole($role);
        $this->actingAs($with)->get(route('admin.turn-usage.index'))->assertOk();
    }

    public function test_relay_credentials_carry_the_doctor_tag(): void
    {
        config(['services.webrtc.cloudflare_turn_key_id' => 'key1', 'services.webrtc.cloudflare_turn_api_token' => 'tok1']);
        Http::fake(['rtc.live.cloudflare.com/*' => Http::response(['iceServers' => [['urls' => ['turn:turn.cloudflare.com:3478'], 'username' => 'u', 'credential' => 'c']]])]);

        app(\Modules\VideoCall\Services\WebRtcSignalingService::class)->getIceServers(true, TurnUsageService::tagFor(4, 10));

        Http::assertSent(fn (Request $r) => $r['customIdentifier'] === 'c4-d10');
    }
}

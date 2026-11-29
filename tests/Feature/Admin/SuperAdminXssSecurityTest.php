<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\TestCase;

class SuperAdminXssSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const CLINIC_XSS_PAYLOAD = 'عيادة النور </script><script>window.__xss_clinic=1</script><img src=x onerror=alert(1)>';

    private const FEATURE_NAME_PAYLOAD = 'ميزة خطيرة <img src=x onerror="window.__xss_feat=1">';

    private const FEATURE_KEY_PAYLOAD = 'key_<script>alert(3)</script>';

    protected User $admin;

    protected Clinic $clinic;

    protected Package $currentPackage;

    protected Package $targetPackage;

    protected Feature $retainedFeature;

    protected Feature $addedFeature;

    protected Feature $disableCandidateFeature;

    protected ClinicBilling $billing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->retainedFeature = Feature::create([
            'name' => self::FEATURE_NAME_PAYLOAD,
            'key' => self::FEATURE_KEY_PAYLOAD,
            'description' => 'Retained feature with XSS payload',
            'price' => 100.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->addedFeature = Feature::create([
            'name' => 'ميزة جديدة <svg onload=alert(4)>',
            'key' => 'new_<img_src=x>',
            'description' => 'Added feature with XSS payload',
            'price' => 200.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->disableCandidateFeature = Feature::create([
            'name' => 'إضافة <script>alert(5)</script>',
            'key' => 'addon_<script>',
            'description' => 'Addon candidate for disabling',
            'price' => 50.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->currentPackage = Package::create([
            'name' => 'الباقة الأساسية',
            'price' => 300.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->currentPackage->features()->attach([$this->retainedFeature->id]);

        $this->targetPackage = Package::create([
            'name' => 'الباقة المتقدمة',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->targetPackage->features()->attach([
            $this->retainedFeature->id,
            $this->addedFeature->id,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01012345678',
            'name' => self::CLINIC_XSS_PAYLOAD,
            'primary_color' => '#123456',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => Str::random(48),
            'workspace_short_code' => 'XSS<img src=x>',
        ]);

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->retainedFeature->id,
            'is_enabled' => true,
            'price' => 100.00,
        ]);

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->disableCandidateFeature->id,
            'is_enabled' => true,
            'price' => 50.00,
        ]);

        $this->billing = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->currentPackage->id,
            'amount' => 350.00,
            'billing_cycle' => 'monthly',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 month')),
            'months_count' => 1,
            'gross_amount' => 350.00,
            'net_amount' => 350.00,
            'payment_status' => 'paid',
        ]);
    }

    public function test_clinics_index_escapes_stored_xss_and_uses_safe_dom_rendering_for_package_modal(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.clinics.index'));

        $response->assertOk();

        // Malicious clinic name must be HTML-escaped everywhere on the page
        $response->assertDontSee('</script><script>window.__xss_clinic=1</script>', false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
        $response->assertSee(e(self::CLINIC_XSS_PAYLOAD), false);

        // Package change preview modal must use safe DOM builders instead of .html(...) concatenation
        $response->assertSee('id="packageChangeModal"', false);
        $response->assertSee('renderFeatureDiffList', false);
        $response->assertSee('renderDisableCandidates', false);
        $response->assertSee('document.createTextNode', false);
        $response->assertDontSee('.html(activeHtml)', false);
        $response->assertDontSee('.html(remainHtml)', false);
        $response->assertDontSee('.html(disableHtml)', false);
    }

    public function test_clinics_show_escapes_stored_xss_in_print_qr_guide_and_package_modal(): void
    {
        if (! class_exists(\Endroid\QrCode\QrCode::class)) {
            $this->partialMock(\App\Services\Admin\WorkspaceService::class, function ($mock): void {
                $mock->shouldReceive('buildQrImageSvg')
                    ->once()
                    ->andReturn('<svg width="300" height="300" xmlns="http://www.w3.org/2000/svg"></svg>');
            });
        }

        $response = $this->actingAs($this->admin)
            ->get(route('admin.clinics.show', $this->clinic));

        $response->assertOk();

        // Stored XSS payloads in clinic name, feature name/key, and short code must not appear raw
        $response->assertDontSee('</script><script>window.__xss_clinic=1</script>', false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
        $response->assertDontSee('<img src=x onerror="window.__xss_feat=1">', false);
        $response->assertDontSee('key_<script>alert(3)</script>', false);
        $response->assertDontSee('XSS<img src=x>', false);

        // printQr must avoid document.write / raw json_encode and assign text via DOM properties
        $response->assertDontSee('win.document.write', false);
        $response->assertSee('heading.textContent = clinicName', false);
        $response->assertSee('doc.title = qrTitle + clinicName', false);
        $response->assertSee('doc.importNode(node, true)', false);

        // Shared package change modal must use safe DOM builders
        $response->assertSee('renderFeatureDiffList', false);
        $response->assertSee('renderDisableCandidates', false);
        $response->assertDontSee('.html(activeHtml)', false);
        $response->assertDontSee('.html(remainHtml)', false);
        $response->assertDontSee('.html(disableHtml)', false);
    }

    public function test_package_change_preview_endpoint_returns_expected_feature_buckets(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.clinics.preview-package-change', $this->clinic), [
                'package_id' => $this->targetPackage->id,
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $data = $response->json();

        $this->assertCount(1, $data['to_be_activated']);
        $this->assertSame($this->addedFeature->name, $data['to_be_activated'][0]['name']);

        $this->assertCount(1, $data['to_remain_active']);
        $this->assertSame(self::FEATURE_NAME_PAYLOAD, $data['to_remain_active'][0]['name']);

        $this->assertCount(1, $data['candidates_for_disabling']);
        $this->assertSame($this->disableCandidateFeature->name, $data['candidates_for_disabling'][0]['name']);
    }

    public function test_subscriptions_create_and_edit_use_safe_dom_rendering(): void
    {
        $createResponse = $this->actingAs($this->admin)
            ->get(route('admin.subscriptions.create', ['clinic_id' => $this->clinic->id]));

        $createResponse->assertOk();
        $createResponse->assertDontSee('</script><script>window.__xss_clinic=1</script>', false);
        $createResponse->assertDontSee('<img src=x onerror=alert(1)>', false);
        $createResponse->assertDontSee('.html(badgesHtml)', false);
        $createResponse->assertDontSee('badgesHtml +=', false);
        $createResponse->assertSee('document.createTextNode', false);

        $editResponse = $this->actingAs($this->admin)
            ->get(route('admin.subscriptions.edit', $this->billing));

        $editResponse->assertOk();
        $editResponse->assertDontSee('</script><script>window.__xss_clinic=1</script>', false);
        $editResponse->assertDontSee('<img src=x onerror=alert(1)>', false);
        $editResponse->assertDontSee(".html('<i class=\"fa fa-exclamation-triangle\"></i> ' + warningMsg)", false);

        $detailsResponse = $this->actingAs($this->admin)
            ->getJson(route('admin.subscriptions.clinic-package-details', $this->clinic));

        $detailsResponse->assertOk()
            ->assertJson(['success' => true]);

        $featureNames = collect($detailsResponse->json('details.active_features'))->pluck('name')->all();
        $this->assertContains(self::FEATURE_NAME_PAYLOAD, $featureNames);
        $this->assertContains($this->disableCandidateFeature->name, $featureNames);
    }
}

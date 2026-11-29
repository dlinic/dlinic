<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicStaff;
use App\Models\Package;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantRouteClinicIdLinksTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected Specialty $specialty;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'الباقة الأساسية',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'package_id' => $this->package->id,
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01012345678',
            'name' => 'عيادة الأمل',
            'slug' => 'al-amal-clinic',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_clinic_apps_views_include_clinic_id_in_all_routes(): void
    {
        $app = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق الأمل',
            'primary_color' => '#123456',
            'status' => 'ready',
            'last_telemetry_ping_at' => now(),
            'crash_reports_count' => 1,
        ]);

        $expectedShowUrl = route('admin.clinic-apps.show', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]);
        $expectedEditUrl = route('admin.clinic-apps.edit', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]);
        $expectedUpdateUrl = route('admin.clinic-apps.update', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]);

        $indexResponse = $this->actingAs($this->admin)->get(route('admin.clinic-apps.index'));
        $indexResponse->assertOk();
        $indexHtml = $indexResponse->getContent();
        $this->assertSame(2, substr_count($indexHtml, e($expectedShowUrl)));
        $this->assertStringContainsString(e($expectedEditUrl), $indexHtml);

        $telemetryResponse = $this->actingAs($this->admin)->get(route('admin.clinic-apps.telemetry'));
        $telemetryResponse->assertOk();
        $telemetryResponse->assertSee($expectedShowUrl);

        $editResponse = $this->actingAs($this->admin)->get(route('admin.clinic-apps.edit', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]));
        $editResponse->assertOk();
        $editResponse->assertSee($expectedUpdateUrl);
    }

    public function test_branches_views_include_clinic_id_in_all_routes(): void
    {
        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي',
            'phone' => '0223456789',
            'address' => 'المعادي، القاهرة',
            'status' => 'active',
        ]);

        $expectedShowUrl = route('admin.branches.show', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]);
        $expectedEditUrl = route('admin.branches.edit', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]);
        $expectedUpdateUrl = route('admin.branches.update', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]);

        $indexResponse = $this->actingAs($this->admin)->get(route('admin.branches.index'));
        $indexResponse->assertOk();
        $indexHtml = $indexResponse->getContent();
        $this->assertSame(3, substr_count($indexHtml, e($expectedShowUrl)));
        $this->assertStringContainsString(e($expectedEditUrl), $indexHtml);

        $showResponse = $this->actingAs($this->admin)->get(route('admin.branches.show', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]));
        $showResponse->assertOk();
        $showResponse->assertSee($expectedEditUrl);

        $editResponse = $this->actingAs($this->admin)->get(route('admin.branches.edit', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]));
        $editResponse->assertOk();
        $editResponse->assertSee($expectedUpdateUrl);
    }

    public function test_clinics_views_include_clinic_id_in_branch_and_kyc_routes(): void
    {
        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المهندسين',
            'phone' => '0233456789',
            'address' => 'المهندسين، الجيزة',
            'status' => 'active',
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
        ]);

        $doctorStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. أحمد سامي',
            'phone' => '01012345678',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
            'kyc_status' => 'pending',
            'syndicate_card_path' => 'kyc/syndicate.pdf',
            'medical_license_path' => 'kyc/license.pdf',
            'facility_license_path' => 'kyc/facility.pdf',
        ]);

        $showResponse = $this->actingAs($this->admin)->get(route('admin.clinics.show', $this->clinic));
        $showResponse->assertOk();
        $showResponse->assertSee(route('admin.branches.show', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]));
        $showResponse->assertSee(route('admin.branches.edit', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]));

        $editResponse = $this->actingAs($this->admin)->get(route('admin.clinics.edit', $this->clinic));
        $editResponse->assertOk();
        $editResponse->assertSee(route('admin.doctor-kyc.show', ['doctor' => $doctorStaff->id, 'clinic_id' => $this->clinic->id]));
        $editResponse->assertSee(route('admin.doctor-kyc.document', ['doctor' => $doctorStaff->id, 'type' => 'syndicate', 'clinic_id' => $this->clinic->id]));
        $editResponse->assertSee(route('admin.doctor-kyc.document', ['doctor' => $doctorStaff->id, 'type' => 'license', 'clinic_id' => $this->clinic->id]));
        $editResponse->assertSee(route('admin.doctor-kyc.document', ['doctor' => $doctorStaff->id, 'type' => 'facility', 'clinic_id' => $this->clinic->id]));
    }

    public function test_subscriptions_views_include_clinic_id_in_update_and_refund_routes(): void
    {
        $subscription = ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 500,
            'net_amount' => 500,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض اختبار',
            'phone' => '01099887766',
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'amount' => 250,
            'currency' => 'EGP',
            'payment_method' => 'paymob_card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'txn_test_123',
            'status' => 'paid',
        ]);

        $editResponse = $this->actingAs($this->admin)->get(route('admin.subscriptions.edit', ['subscription' => $subscription, 'clinic_id' => $subscription->clinic_id]));
        $editResponse->assertOk();
        $editResponse->assertSee(route('admin.subscriptions.update', ['subscription' => $subscription, 'clinic_id' => $subscription->clinic_id]));

        $paymentsResponse = $this->actingAs($this->admin)->get(route('admin.patient-payments.index'));
        $paymentsResponse->assertOk();
        $paymentsResponse->assertSee(route('admin.patient-payments.refund', ['payment' => $payment->id, 'clinic_id' => $payment->clinic_id]));
    }
}

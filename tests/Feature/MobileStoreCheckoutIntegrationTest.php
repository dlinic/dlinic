<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\StoreProduct;
use Tests\TestCase;

class MobileStoreCheckoutIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_checkout_order_admin_status_and_tracking_are_connected(): void
    {
        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $specialty = Specialty::create(['name' => 'طب الأطفال', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة متجر الاختبار',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01012340001',
            'primary_color' => '#0284c7',
            'slug' => 'store-checkout-test',
            'status' => 'active',
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض الاختبار',
            'phone' => '01012340002',
            'password' => bcrypt('secret123'),
        ]);
        $product = StoreProduct::create([
            'clinic_id' => $clinic->id,
            'name' => 'ميزان حرارة للاختبار',
            'category' => 'مستلزمات الأطفال',
            'price' => 450,
            'stock' => 3,
            'is_visible' => true,
        ]);
        $role = Role::create([
            'clinic_id' => $clinic->id,
            'name' => 'Doctor',
            'slug' => 'doctor',
        ]);
        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. اختبار',
            'phone' => '01012340003',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $storeFeature = \App\Models\Feature::firstOrCreate(
            ['key' => 'clinic-store'],
            ['name' => 'متجر العيادة والمستلزمات الطبية', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );

        \App\Models\ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $storeFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );

        $this->actingAs($patient, 'patient')
            ->postJson('/mobile/store/cart/items', [
                'clinic_id' => $clinic->id,
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $checkout = $this->actingAs($patient, 'patient')->postJson('/mobile/store/checkout', [
            'clinic_id' => $clinic->id,
            'customer_name' => $patient->name,
            'customer_phone' => $patient->phone,
            'delivery_address' => 'القاهرة، مصر الجديدة',
        ]);
        $checkout->assertOk()->assertJsonPath('success', true);

        $orderId = $checkout->json('order.id');
        $this->assertNotEmpty($orderId);
        $this->assertDatabaseHas('clinic_store_orders', [
            'order_number' => $orderId,
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'status' => 'pending',
        ]);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseHas('clinic_store_order_items', [
            'order_id' => \Modules\Clinic\Models\StoreOrder::where('order_number', $orderId)->value('id'),
            'product_id' => $product->id,
            'quantity' => 2,
            'line_total' => 900,
        ]);

        $this->actingAs($doctor, 'staff');
        foreach (['confirmed', 'preparing', 'shipping'] as $status) {
            $this->postJson('/mobile/doctor-admin/store-orders/'.$orderId.'/status', ['status' => $status])
                ->assertOk()
                ->assertJsonPath('success', true);
        }
        auth('staff')->forgetUser();

        $this->actingAs($patient, 'patient')
            ->get('/mobile/store/order-tracking?clinic_id='.$clinic->id.'&order_id='.$orderId)
            ->assertOk()
            ->assertSee($clinic->name)
            ->assertSee($product->name)
            ->assertSee('خرج للتوصيل');
    }
}

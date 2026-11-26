<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\StoreProduct;
use Tests\TestCase;

class MobileStoreTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicDental;

    protected Clinic $clinicPediatric;

    protected Patient $patientDental;

    protected Patient $patientPediatric;

    protected StoreProduct $dentalProduct;

    protected StoreProduct $pediatricProduct;

    protected ClinicStaff $doctorDental;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $dentalSpecialty = Specialty::create([
            'name' => 'طب وجراحة الأسنان',
            'is_active' => true,
        ]);

        $this->clinicDental = Clinic::create([
            'specialty_id' => $dentalSpecialty->id,
            'name' => 'عيادات السلام لطب وتجميل الأسنان',
            'doctor_name' => 'د. محمود علي فهمي',
            'doctor_phone' => '01011122233',
            'primary_color' => '#0d9488',
            'slug' => 'al-salam-dental',
            'status' => 'active',
        ]);

        $pediatricSpecialty = Specialty::create([
            'name' => 'طب الأطفال والحديثي الولادة',
            'is_active' => true,
        ]);

        $this->clinicPediatric = Clinic::create([
            'specialty_id' => $pediatricSpecialty->id,
            'name' => 'عيادة الأمل لطب الأطفال والحديثي الولادة',
            'doctor_name' => 'د. سارة مصطفى الحسيني',
            'doctor_phone' => '01099887766',
            'primary_color' => '#f59e0b',
            'slug' => 'al-amal-pediatrics',
            'status' => 'active',
        ]);

        $this->dentalProduct = StoreProduct::create([
            'clinic_id' => $this->clinicDental->id,
            'name' => 'Sonic Pro Ultra',
            'category' => 'العناية بالأسنان',
            'description' => 'فرشاة أسنان كهربائية للاستخدام المنزلي.',
            'price' => 1250,
            'stock' => 12,
            'features' => ['تنظيف لطيف'],
            'is_visible' => true,
        ]);
        $this->pediatricProduct = StoreProduct::create([
            'clinic_id' => $this->clinicPediatric->id,
            'name' => 'ميزان حرارة ذكي بالأشعة تحت الحمراء',
            'category' => 'مستلزمات الأطفال',
            'description' => 'ميزان حرارة منزلي للأطفال.',
            'price' => 780,
            'stock' => 9,
            'features' => ['قراءة سريعة'],
            'is_visible' => true,
        ]);
        $this->patientDental = Patient::create([
            'clinic_id' => $this->clinicDental->id,
            'name' => 'مريض اختبار الأسنان',
            'phone' => '01011122234',
            'password' => bcrypt('secret123'),
        ]);
        $this->patientPediatric = Patient::create([
            'clinic_id' => $this->clinicPediatric->id,
            'name' => 'مريض اختبار الأطفال',
            'phone' => '01099887767',
            'password' => bcrypt('secret123'),
        ]);
        $role = Role::create([
            'clinic_id' => $this->clinicDental->id,
            'name' => 'Doctor',
            'slug' => 'doctor',
        ]);
        $this->doctorDental = ClinicStaff::create([
            'clinic_id' => $this->clinicDental->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. محمود علي فهمي',
            'phone' => '01011122235',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $storeFeature = Feature::firstOrCreate(
            ['key' => 'clinic-store'],
            ['name' => 'متجر العيادة والمستلزمات الطبية', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicDental->id, 'feature_id' => $storeFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicPediatric->id, 'feature_id' => $storeFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );
    }

    public function test_store_catalog_renders_dynamically_per_clinic(): void
    {
        // Dental clinic
        $dentalResponse = $this->get('/mobile/store?clinic_id='.$this->clinicDental->id);
        $dentalResponse->assertStatus(200);
        $dentalResponse->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $dentalResponse->assertSee('د. محمود علي فهمي');
        $dentalResponse->assertSee('Sonic Pro Ultra');

        // Pediatric clinic
        $pediatricResponse = $this->get('/mobile/store?clinic_id='.$this->clinicPediatric->id);
        $pediatricResponse->assertStatus(200);
        $pediatricResponse->assertSee('عيادة الأمل لطب الأطفال والحديثي الولادة');
        $pediatricResponse->assertSee('د. سارة مصطفى الحسيني');
        $pediatricResponse->assertSee('ميزان حرارة ذكي بالأشعة تحت الحمراء');
    }

    public function test_product_details_displays_correct_clinic_and_doctor_recommendation(): void
    {
        $response = $this->get('/mobile/store/product/'.$this->dentalProduct->id.'?clinic_id='.$this->clinicDental->id);
        $response->assertStatus(200);
        $response->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $response->assertSee($this->dentalProduct->name);
    }

    public function test_cart_displays_correct_clinic_and_items(): void
    {
        $this->addProductToCart($this->patientDental, $this->clinicDental, $this->dentalProduct);
        $response = $this->actingAs($this->patientDental, 'patient')
            ->get('/mobile/store/cart?clinic_id='.$this->clinicDental->id);
        $response->assertStatus(200);
        $response->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $response->assertSee($this->dentalProduct->name);
        $response->assertSee('ملخص الطلب');
    }

    public function test_checkout_creates_order_and_redirects_to_tracking(): void
    {
        $this->addProductToCart($this->patientDental, $this->clinicDental, $this->dentalProduct);
        $response = $this->actingAs($this->patientDental, 'patient')->post('/mobile/store/checkout', [
            'clinic_id' => $this->clinicDental->id,
            'customer_name' => $this->patientDental->name,
            'customer_phone' => $this->patientDental->phone,
            'delivery_address' => 'القاهرة، المعادي، شارع 9',
        ]);
        $response->assertStatus(302);
        $response->assertRedirect();

        // Follow redirect to tracking page
        $trackingUrl = $response->headers->get('Location');
        $this->assertStringContainsString('/mobile/store/order-tracking', $trackingUrl);

        $trackingResponse = $this->get($trackingUrl);
        $trackingResponse->assertStatus(200);
        $trackingResponse->assertSee('حالة الطلب');
        $trackingResponse->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $trackingResponse->assertSee($this->dentalProduct->name);
        $trackingResponse->assertSee('بانتظار تأكيد العيادة');
    }

    public function test_orders_history_displays_placed_orders(): void
    {
        // Place an order first
        $this->addProductToCart($this->patientPediatric, $this->clinicPediatric, $this->pediatricProduct);
        $this->actingAs($this->patientPediatric, 'patient')->post('/mobile/store/checkout', [
            'clinic_id' => $this->clinicPediatric->id,
            'customer_name' => $this->patientPediatric->name,
            'customer_phone' => $this->patientPediatric->phone,
            'delivery_address' => 'القاهرة، مدينة نصر',
        ])->assertRedirect();

        $response = $this->actingAs($this->patientPediatric, 'patient')
            ->get('/mobile/store/orders-history?clinic_id='.$this->clinicPediatric->id);
        $response->assertStatus(200);
        $response->assertSee('عيادة الأمل لطب الأطفال والحديثي الولادة');
        $response->assertSee('سجل طلباتي ومشترياتي');
    }

    public function test_wishlist_reviews_screen_renders_successfully(): void
    {
        $response = $this->actingAs($this->patientDental, 'patient')
            ->get('/mobile/store/wishlist-reviews?clinic_id='.$this->clinicDental->id);
        $response->assertStatus(200);
        $response->assertSee('المفضلات والتقييمات');
        $response->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $response->assertSee('المنتجات المحفوظة في المفضلة');
    }

    public function test_checkout_syncs_order_to_doctor_admin_hub(): void
    {
        $this->addProductToCart($this->patientDental, $this->clinicDental, $this->dentalProduct);
        $response = $this->actingAs($this->patientDental, 'patient')->post('/mobile/store/checkout', [
            'clinic_id' => $this->clinicDental->id,
            'customer_name' => $this->patientDental->name,
            'customer_phone' => $this->patientDental->phone,
            'delivery_address' => 'القاهرة، مصر الجديدة',
        ]);

        $response->assertStatus(302);
        $trackingUrl = $response->headers->get('Location');
        parse_str(parse_url($trackingUrl, PHP_URL_QUERY), $params);
        $orderId = $params['order_id'] ?? null;
        $this->assertNotNull($orderId);

        // Verify Doctor Hub has this order via public admin method
        session(['active_clinic_id' => $this->clinicDental->id]);
        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $hubData = $hubService->getStoreOrdersAdminData();
        $this->assertNotEmpty($hubData['orders']);
        $match = collect($hubData['orders'])->firstWhere('id', $orderId);
        $this->assertNotNull($match);
        $this->assertEquals('pending', $match['status_key']);
    }

    public function test_doctor_admin_status_update_reflects_in_patient_tracking(): void
    {
        $this->addProductToCart($this->patientDental, $this->clinicDental, $this->dentalProduct);
        $response = $this->actingAs($this->patientDental, 'patient')->post('/mobile/store/checkout', [
            'clinic_id' => $this->clinicDental->id,
            'customer_name' => $this->patientDental->name,
            'customer_phone' => $this->patientDental->phone,
            'delivery_address' => 'الإسكندرية، سموحة',
        ]);

        $trackingUrl = $response->headers->get('Location');
        parse_str(parse_url($trackingUrl, PHP_URL_QUERY), $params);
        $orderId = $params['order_id'];

        // Doctor moves the real order through the allowed status progression.
        $this->actingAs($this->doctorDental, 'staff');
        foreach (['confirmed', 'preparing', 'shipping'] as $status) {
            $this->postJson('/mobile/doctor-admin/store-orders/'.$orderId.'/status', ['status' => $status])
                ->assertOk()
                ->assertJsonPath('success', true);
        }
        auth('staff')->forgetUser();

        // Check that tracking page reflects updated status
        $trackingResponse = $this->actingAs($this->patientDental, 'patient')
            ->get('/mobile/store/order-tracking?clinic_id='.$this->clinicDental->id.'&order_id='.$orderId);
        $trackingResponse->assertStatus(200);
        $trackingResponse->assertSee('خرج للتوصيل');
    }

    private function addProductToCart(Patient $patient, Clinic $clinic, StoreProduct $product): void
    {
        $this->actingAs($patient, 'patient')
            ->postJson('/mobile/store/cart/items', [
                'clinic_id' => $clinic->id,
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_product_without_image_gets_smart_medical_svg_fallback(): void
    {
        $thermometer = StoreProduct::create([
            'clinic_id' => $this->clinicDental->id,
            'name' => 'ميزان حرارة إلكتروني متطور',
            'category' => 'أجهزة قياس',
            'description' => 'ميزان حرارة سريع ودقيق',
            'price' => 150.00,
            'stock' => 10,
            'is_visible' => true,
            'image' => null,
        ]);

        $service = app(\App\Services\Mobile\ClinicStoreService::class);
        $products = $service->getClinicProducts($this->clinicDental->id);

        $found = collect($products)->firstWhere('id', $thermometer->id);
        $this->assertNotNull($found);
        $this->assertEquals('/images/store/thermometer.svg', $found['image']);
    }

    public function test_add_to_cart_via_json_request_succeeds_and_updates_count(): void
    {
        $response = $this->actingAs($this->patientDental, 'patient')
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->dentalProduct->id,
                'quantity' => 2,
                'clinic_id' => $this->clinicDental->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 2);
    }
}

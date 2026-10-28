<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileStoreTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicDental;

    protected Clinic $clinicPediatric;

    protected function setUp(): void
    {
        parent::setUp();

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
        $response = $this->get('/mobile/store/product/101?clinic_id='.$this->clinicDental->id);
        $response->assertStatus(200);
        $response->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $response->assertSee('توصية د. محمود علي فهمي:');
    }

    public function test_cart_displays_correct_clinic_and_items(): void
    {
        $response = $this->get('/mobile/store/cart?clinic_id='.$this->clinicDental->id);
        $response->assertStatus(200);
        $response->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $response->assertSee('ملخص الطلب');
    }

    public function test_checkout_creates_order_and_redirects_to_tracking(): void
    {
        $payload = [
            'clinic_id' => $this->clinicDental->id,
            'address' => 'القاهرة، المعادي، شارع 9',
            'phone' => '01011122233',
        ];

        $response = $this->post('/mobile/store/checkout', $payload);
        $response->assertStatus(302);
        $response->assertRedirect();

        // Follow redirect to tracking page
        $trackingUrl = $response->headers->get('Location');
        $this->assertStringContainsString('/mobile/store/order-tracking', $trackingUrl);

        $trackingResponse = $this->get($trackingUrl);
        $trackingResponse->assertStatus(200);
        $trackingResponse->assertSee('تتبع شحن وتوصيل الطلب');
        $trackingResponse->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $trackingResponse->assertSee('جاري تجهيز وتغليف المستلزمات الطبية');
    }

    public function test_orders_history_displays_placed_orders(): void
    {
        // Place an order first
        $this->post('/mobile/store/checkout', [
            'clinic_id' => $this->clinicPediatric->id,
        ]);

        $response = $this->get('/mobile/store/orders-history?clinic_id='.$this->clinicPediatric->id);
        $response->assertStatus(200);
        $response->assertSee('عيادة الأمل لطب الأطفال والحديثي الولادة');
        $response->assertSee('سجل طلباتي ومشترياتي');
    }

    public function test_wishlist_reviews_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/store/wishlist-reviews?clinic_id='.$this->clinicDental->id);
        $response->assertStatus(200);
        $response->assertSee('المفضلات والتقييمات');
        $response->assertSee('عيادات السلام لطب وتجميل الأسنان');
        $response->assertSee('المنتجات المحفوظة في المفضلة');
    }

    public function test_checkout_syncs_order_to_doctor_admin_hub(): void
    {
        $response = $this->post('/mobile/store/checkout', [
            'clinic_id' => $this->clinicDental->id,
            'address' => 'القاهرة، مصر الجديدة',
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
        $this->assertEquals('preparing', $match['status_key']);
    }

    public function test_doctor_admin_status_update_reflects_in_patient_tracking(): void
    {
        $response = $this->post('/mobile/store/checkout', [
            'clinic_id' => $this->clinicDental->id,
            'address' => 'الإسكندرية، سموحة',
        ]);

        $trackingUrl = $response->headers->get('Location');
        parse_str(parse_url($trackingUrl, PHP_URL_QUERY), $params);
        $orderId = $params['order_id'];

        // Doctor updates order status using public action
        session(['active_clinic_id' => $this->clinicDental->id]);
        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $hubService->updateOrderStatus($orderId, 'shipping');

        // Check that tracking page reflects updated status
        $trackingResponse = $this->get('/mobile/store/order-tracking?clinic_id='.$this->clinicDental->id.'&order_id='.$orderId);
        $trackingResponse->assertStatus(200);
        $trackingResponse->assertSee('خرج للشحن');
    }
}

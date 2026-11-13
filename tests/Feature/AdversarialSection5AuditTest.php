<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreOrderItem;
use Modules\Clinic\Models\StoreProduct;
use Tests\TestCase;

class AdversarialSection5AuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;
    protected Clinic $clinic2;
    protected Patient $patient1;
    protected Patient $patient2;
    protected StoreProduct $product1;
    protected StoreProduct $product2;
    protected string $patient1Token;
    protected string $patient2Token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $specialty = Specialty::create(['name' => 'طب الأسنان', 'is_active' => true]);

        // Clinic 1
        $this->clinic1 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة دنتال كير',
            'doctor_name' => 'د. حازم القاضي',
            'doctor_phone' => '01011122233',
            'primary_color' => '#0d9488',
            'slug' => 'dental-care',
            'status' => 'active',
        ]);

        // Clinic 2
        $this->clinic2 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة كيدز كلينك',
            'doctor_name' => 'د. نهى سليم',
            'doctor_phone' => '01044455566',
            'primary_color' => '#f59e0b',
            'slug' => 'kids-clinic',
            'status' => 'active',
        ]);

        $storeFeature = \App\Models\Feature::firstOrCreate(['key' => 'clinic-store'], [
            'name' => 'متجر العيادة',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        foreach ([$this->clinic1, $this->clinic2] as $c) {
            \App\Models\ClinicFeature::firstOrCreate([
                'clinic_id' => $c->id,
                'feature_id' => $storeFeature->id,
            ], [
                'price' => 0,
                'is_enabled' => true,
                'is_active' => true,
            ]);
        }

        // Product in Clinic 1
        $this->product1 = StoreProduct::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'فرشاة أسنان كهربائية ذكية',
            'category' => 'العناية بالأسنان',
            'price' => 500.00,
            'stock' => 5,
            'is_visible' => true,
        ]);

        // Product in Clinic 2
        $this->product2 = StoreProduct::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'فيتامينات أطفال للمناعة',
            'category' => 'مكملات غذائية',
            'price' => 200.00,
            'stock' => 10,
            'is_visible' => true,
        ]);

        // Patients
        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'خالد يوسف',
            'phone' => '01099881122',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'رنا عادل',
            'phone' => '01122339988',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);

        $this->patient1Token = $this->patient1->createToken('token', ['guard:patient', 'clinic:'.$this->clinic1->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('token', ['guard:patient', 'clinic:'.$this->clinic1->id])->plainTextToken;
    }

    /**
     * ADVERSARIAL TEST 1: Cross-Tenant Product Cart Poisoning
     * Patient of Clinic 1 attempts to add Product 2 (belonging to Clinic 2) into their cart.
     */
    public function test_cross_tenant_product_cart_addition_is_strictly_rejected(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->post('/mobile/store/cart/items', [
                'product_id' => $this->product2->id, // Belongs to Clinic 2!
                'quantity' => 1,
                'clinic_id' => $this->clinic1->id,
            ]);

        // Must reject with 404 Not Found (scoped out of clinic)
        $this->assertEquals(404, $response->status(), 'Cross-tenant breach: Product of Clinic 2 was added to Clinic 1 cart!');
    }

    /**
     * ADVERSARIAL TEST 2: Price Manipulation Tampering Attack
     * An attacker attempts to inject a fake manipulated price (e.g. 1.00 EGP instead of 500.00 EGP).
     */
    public function test_price_manipulation_at_checkout_is_ignored_and_computed_from_db(): void
    {
        // First add valid product to cart
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->post('/mobile/store/cart/items', [
                'product_id' => $this->product1->id,
                'quantity' => 2,
                'clinic_id' => $this->clinic1->id,
            ]);

        // Attacker attempts checkout while sending forged price fields
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->post('/mobile/store/checkout', [
                'customer_name' => 'خالد يوسف',
                'customer_phone' => '01099881122',
                'delivery_address' => 'شارع عباس العقاد - مدينة نصر',
                'price' => 1.00,       // Manipulated!
                'subtotal' => 2.00,    // Manipulated!
                'total' => 2.00,       // Manipulated!
                'discount' => 998.00,  // Manipulated!
                'clinic_id' => $this->clinic1->id,
            ]);

        $order = StoreOrder::where('clinic_id', $this->clinic1->id)->where('patient_id', $this->patient1->id)->first();
        $this->assertNotNull($order, 'Order must be created');
        
        // Assert backend calculated 500 * 2 = 1000.00 EGP strictly from DB, ignoring client forgery
        $this->assertEquals(1000.00, (float) $order->total, 'Financial Fraud Breach: Manipulated price was accepted at checkout!');
        $this->assertEquals(1000.00, (float) $order->subtotal);
    }

    /**
     * ADVERSARIAL TEST 3: Order Tracking IDOR Protection
     * Patient 2 attempts to view Patient 1's order tracking details.
     */
    public function test_order_tracking_idor_is_blocked_for_other_patients(): void
    {
        // Create an order for Patient 1
        $order1 = StoreOrder::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'order_number' => 'ORD-SECRET-1001',
            'customer_name' => 'خالد يوسف',
            'customer_phone' => '01099881122',
            'delivery_address' => 'عنوان خاص وحساس للمريض 1',
            'subtotal' => 500.00,
            'shipping' => 0,
            'total' => 500.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'confirmed',
        ]);

        // Patient 2 attempts to track Patient 1's order
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->actingAs($this->patient2, 'patient')
            ->get("/mobile/store/order-tracking?order_id={$order1->order_number}&clinic_id={$this->clinic1->id}");

        $response->assertStatus(200);
        $orderData = $response->viewData('data');

        // Order data must be empty for unauthorized viewer
        $this->assertEmpty($orderData, 'IDOR Vulnerability: Patient 2 was able to view Patient 1 private order tracking details!');
    }

    /**
     * ADVERSARIAL TEST 4: Fake / Unverified Review Injection Attack
     * Patient 1 attempts to review a product they never purchased.
     */
    public function test_fake_review_without_verified_delivery_is_forbidden(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->postJson('/mobile/store/reviews', [
                'product_id' => $this->product1->id,
                'rating' => 5,
                'comment' => 'تقييم زائف لمنتج لم أشتريه قط!',
                'clinic_id' => $this->clinic1->id,
            ]);

        // Must reject with 403 Forbidden
        $this->assertEquals(403, $response->status(), 'Anti-Fraud Failure: Unverified patient review was accepted without purchase!');
    }

    /**
     * ADVERSARIAL TEST 5: Legitimate Review Allowed After Verified Delivery
     */
    public function test_verified_purchaser_can_review_after_delivery(): void
    {
        // Create a delivered order with item
        $order = StoreOrder::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'order_number' => 'ORD-DELIVERED-2002',
            'customer_name' => 'خالد يوسف',
            'customer_phone' => '01099881122',
            'delivery_address' => 'القاهرة',
            'subtotal' => 500.00,
            'shipping' => 0,
            'total' => 500.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'paid',
            'status' => 'delivered', // DELIVERED!
        ]);

        StoreOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product1->id,
            'product_name' => $this->product1->name,
            'unit_price' => $this->product1->price,
            'quantity' => 1,
            'line_total' => $this->product1->price,
        ]);

        // Now Patient 1 reviews the delivered product
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->post('/mobile/store/reviews', [
                'product_id' => $this->product1->id,
                'rating' => 5,
                'comment' => 'منتج ممتاز ومطابق لتعليمات الطبيب.',
                'clinic_id' => $this->clinic1->id,
            ]);

        $this->assertContains($response->status(), [200, 302]);
        $this->assertDatabaseHas('clinic_store_reviews', [
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'product_id' => $this->product1->id,
            'rating' => 5,
        ]);
    }

    /**
     * ADVERSARIAL TEST 6: Stock Decrement & Exhaustion
     */
    public function test_stock_decrements_accurately_upon_order_creation(): void
    {
        $initialStock = $this->product1->stock; // 5

        // Add 3 to cart
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->post('/mobile/store/cart/items', [
                'product_id' => $this->product1->id,
                'quantity' => 3,
                'clinic_id' => $this->clinic1->id,
            ]);

        // Checkout
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->post('/mobile/store/checkout', [
                'customer_name' => 'خالد يوسف',
                'customer_phone' => '01099881122',
                'delivery_address' => 'الإسكندرية',
                'clinic_id' => $this->clinic1->id,
            ]);

        // Stock must be 5 - 3 = 2
        $this->assertEquals($initialStock - 3, $this->product1->fresh()->stock);
    }

    /**
     * ADVERSARIAL TEST 7: Invalid Egyptian Phone Rejection at Checkout
     */
    public function test_checkout_rejects_invalid_egyptian_phone_number(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->post('/mobile/store/cart/items', [
                'product_id' => $this->product1->id,
                'quantity' => 1,
                'clinic_id' => $this->clinic1->id,
            ]);

        // Attempt checkout with fake/malformed phone number
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->postJson('/mobile/store/checkout', [
                'customer_name' => 'محمد أحمد',
                'customer_phone' => '123456', // malformed
                'delivery_address' => 'القاهرة',
                'clinic_id' => $this->clinic1->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['customer_phone']);
    }
}

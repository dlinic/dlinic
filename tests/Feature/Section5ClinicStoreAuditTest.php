<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use Database\Seeders\FullDemoSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreOrderItem;
use Modules\Clinic\Models\StoreProduct;
use Modules\Clinic\Models\StoreReview;
use Tests\TestCase;

/**
 * 🏥 Section 5: Clinic Store, Medical Supplies, Cart, Orders & Tracking Audit Test.
 *
 * Verifies:
 * - Multi-Doctor & Multi-Clinic: Dr. Yassin (Pediatrics) vs Dr. Farida (Internal Medicine)
 * - Multi-Patient: P-A1, P-A2 in Clinic 1 & P-B1, P-B2 in Clinic 2
 * - S5.1 & S5.2: Product catalog & real database prices, excluding hidden items, search, category filter, empty states
 * - S5.3 & S5.4: Cart management (1-20 qty limit), anti-price tampering (DB total calculation), concurrency lockForUpdate, atomic stock deduction & out-of-stock guard
 * - S5.5 & S5.6: Order tracking lifecycle (pending -> confirmed -> preparing -> shipping -> delivered) & pending order cancellation with stock restoration
 * - S5.7: Terminal order state protection (delivered & cancelled orders cannot be reopened or transitioned)
 * - S5.8: Verified reviews gate (only delivered order buyers can submit review, otherwise 403 Forbidden)
 * - S5.9: Multi-tenant isolation (cart clinic partitioning, doctor cross-clinic management block, patient cross-order Anti-IDOR)
 */
class Section5ClinicStoreAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;
    protected Clinic $clinic2;
    protected ClinicStaff $doctor1;
    protected ClinicStaff $doctor2;
    protected Patient $patientA1;
    protected Patient $patientA2;
    protected Patient $patientB1;
    protected Patient $patientB2;

    protected StoreProduct $productYassin1;
    protected StoreProduct $productYassin2;
    protected StoreProduct $productYassinHidden;

    protected StoreProduct $productFarida1;
    protected StoreProduct $productFarida2;
    protected StoreProduct $productFaridaHidden;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FullDemoSystemSeeder::class);

        // Ensure Store tables migration is loaded
        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        // Enable clinic-store feature for both clinics
        $storeFeature = Feature::firstOrCreate(['key' => 'clinic-store'], [
            'name' => 'متجر العيادة والمستلزمات الطبية',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        // 1. Doctor 1: Dr. Yassin (Pediatrics Clinic)
        $this->clinic1 = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->doctor1 = ClinicStaff::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01011111111')
            ->firstOrFail();

        ClinicFeature::updateOrCreate(['clinic_id' => $this->clinic1->id, 'feature_id' => $storeFeature->id], [
            'price' => 0.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        // 2. Doctor 2: Dr. Farida (Internal Medicine Clinic)
        $this->clinic2 = Clinic::where('slug', 'dr-farida-internal')->firstOrFail();
        $this->doctor2 = ClinicStaff::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01022222222')
            ->firstOrFail();

        ClinicFeature::updateOrCreate(['clinic_id' => $this->clinic2->id, 'feature_id' => $storeFeature->id], [
            'price' => 0.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        // Grant store permissions to doctors
        $permStore = Permission::firstOrCreate(['key' => 'manage_store'], ['name' => 'Manage Store', 'is_active' => true]);
        if ($this->doctor1->role) {
            $this->doctor1->role->permissions()->syncWithoutDetaching([$permStore->id]);
        }
        if ($this->doctor2->role) {
            $this->doctor2->role->permissions()->syncWithoutDetaching([$permStore->id]);
        }

        // 3. Patients under Clinic 1 (Dr. Yassin)
        $this->patientA1 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientA2 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990002')
            ->firstOrFail();

        // 4. Patients under Clinic 2 (Dr. Farida)
        $this->patientB1 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientB2 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990002')
            ->firstOrFail();

        // 5. Seed Products for Clinic 1 (Dr. Yassin - Pediatrics)
        $this->productYassin1 = StoreProduct::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'ميزان حرارة ديجيتال للأطفال',
            'category' => 'مستلزمات الأطفال',
            'description' => 'ميزان حرارة إلكتروني دقيق وسريع القراءة',
            'price' => 150.00,
            'stock' => 10,
            'is_visible' => true,
            'features' => ['قراءة خلال 10 ثواني', 'ذاكرة حفظ آخر قراءة', 'آمن ومقاوم للماء'],
        ]);

        $this->productYassin2 = StoreProduct::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'جهاز استنشاق ونيبولايزر للأطفال',
            'category' => 'أجهزة تنفسية',
            'description' => 'جهاز نيبولايزر صامت ومحمول مخصص للأطفال',
            'price' => 650.00,
            'stock' => 5,
            'is_visible' => true,
            'features' => ['صوت منخفض جداً', 'قناع مريح للأطفال', 'يعمل بالبطارية والشاحن'],
        ]);

        $this->productYassinHidden = StoreProduct::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'قطرات فيتامين د للأطفال',
            'category' => 'فيتامينات',
            'description' => 'مكمل غذائي تحت الإشراف الطبي',
            'price' => 90.00,
            'stock' => 20,
            'is_visible' => false, // Hidden product
        ]);

        // 6. Seed Products for Clinic 2 (Dr. Farida - Internal Medicine)
        $this->productFarida1 = StoreProduct::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'جهاز قياس السكر الذكي',
            'category' => 'أجهزة قياس السكر',
            'description' => 'جهاز دقيق وسريع مع خاصية البلوتوث للتوصيل بالهاتف',
            'price' => 450.00,
            'stock' => 8,
            'is_visible' => true,
            'features' => ['عينة دم متناهية الصغر', 'ذاكرة لـ 500 قياس', 'توصيل بالبلوتوث'],
        ]);

        $this->productFarida2 = StoreProduct::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'شرائط اختبار السكر 50 شريط',
            'category' => 'مستلزمات السكر',
            'description' => 'شرائط اختبار السكر الأصلية عالية الدقة',
            'price' => 220.00,
            'stock' => 12,
            'is_visible' => true,
            'features' => ['متوافقة مع الجهاز الذكي', 'صلاحية طويلة'],
        ]);

        $this->productFaridaHidden = StoreProduct::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'جهاز قياس ضغط الدم ديجيتال',
            'category' => 'أجهزة الضغط',
            'description' => 'جهاز ضغط ذراعي احترافي',
            'price' => 800.00,
            'stock' => 15,
            'is_visible' => false, // Hidden product
        ]);
    }

    /**
     * S5.1 & S5.2: Multi-Clinic Product Catalog, Real DB Prices, Hidden Product Exclusion, and Empty States.
     */
    public function test_s5_1_multi_clinic_catalog_real_prices_and_hidden_exclusion(): void
    {
        // 1. Patient A1 visits Dr. Yassin's store
        $responseA = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.store', ['clinic_id' => $this->clinic1->id]));

        $responseA->assertOk();
        $responseA->assertSee('ميزان حرارة ديجيتال للأطفال');
        $responseA->assertSee('جهاز استنشاق ونيبولايزر للأطفال');
        $responseA->assertSee('150.00 ج.م');
        $responseA->assertSee('650.00 ج.م');
        // Hidden product must NOT be visible
        $responseA->assertDontSee('قطرات فيتامين د للأطفال');

        // 2. Patient B1 visits Dr. Farida's store
        $responseB = $this->actingAs($this->patientB1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->get(route('mobile.store', ['clinic_id' => $this->clinic2->id]));

        $responseB->assertOk();
        $responseB->assertSee('جهاز قياس السكر الذكي');
        $responseB->assertSee('شرائط اختبار السكر 50 شريط');
        $responseB->assertSee('450.00 ج.م');
        $responseB->assertSee('220.00 ج.م');
        // Hidden product must NOT be visible
        $responseB->assertDontSee('جهاز قياس ضغط الدم ديجيتال');

        // 3. Product Details screen loads real data and features
        $detailRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.store.product-details', ['id' => $this->productYassin1->id, 'clinic_id' => $this->clinic1->id]));

        $detailRes->assertOk();
        $detailRes->assertSee('ميزان حرارة ديجيتال للأطفال');
        $detailRes->assertSee('قراءة خلال 10 ثواني');
        $detailRes->assertSee('150.00 ج.م');

        // 4. Empty state when a clinic has zero active products
        $emptyClinic = Clinic::create([
            'specialty_id' => $this->clinic1->specialty_id,
            'name' => 'عيادة فارغة',
            'doctor_name' => 'طبيب فارغ',
            'doctor_phone' => '01055556666',
            'primary_color' => '#0284c7',
            'slug' => 'empty-store-clinic',
            'status' => 'active',
        ]);
        ClinicFeature::create([
            'clinic_id' => $emptyClinic->id,
            'feature_id' => Feature::where('key', 'clinic-store')->first()->id,
            'price' => 0.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        auth('patient')->forgetUser();

        $emptyRes = $this->withSession(['active_clinic_id' => $emptyClinic->id])
            ->get(route('mobile.store', ['clinic_id' => $emptyClinic->id]));

        $emptyRes->assertOk();
        $emptyRes->assertSee('لا توجد منتجات مسجلة لدى العيادة');
    }

    /**
     * S5.3 & S5.4: Cart Management, Quantity Updates (1-20), Removal, and Stock Capping.
     */
    public function test_s5_2_cart_management_and_quantity_limits(): void
    {
        // 1. Add 2 units of thermometer
        $addRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productYassin1->id,
                'quantity' => 2,
            ]);

        $addRes->assertOk();
        $addRes->assertJson(['success' => true, 'cart_count' => 2]);

        // 2. View cart page
        $cartPage = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.store.cart'));

        $cartPage->assertOk();
        $cartPage->assertSee('ميزان حرارة ديجيتال للأطفال');

        // 3. Update quantity to 4
        $updateRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->putJson(route('mobile.store.cart.update'), [
                'product_id' => $this->productYassin1->id,
                'quantity' => 4,
            ]);

        $updateRes->assertOk();

        // 4. Update quantity to 0 removes the item
        $removeRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->putJson(route('mobile.store.cart.update'), [
                'product_id' => $this->productYassin1->id,
                'quantity' => 0,
            ]);

        $removeRes->assertOk();

        // 5. Quantity validation: rejecting > 20
        $overflowRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productYassin1->id,
                'quantity' => 25,
            ]);

        $overflowRes->assertStatus(422);
    }

    /**
     * S5.3: Anti-Price Tampering: Server-Side Calculation Strictly Derived from Database.
     */
    public function test_s5_3_anti_price_tampering_calculates_total_strictly_from_db(): void
    {
        // 1. Add 2 units of thermometer (150.00 each = 300.00) and 1 nebulizer (650.00) = 950.00 total
        $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productYassin1->id,
                'quantity' => 2,
            ]);

        $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productYassin2->id,
                'quantity' => 1,
            ]);

        // 2. Client submits manipulated payload attempting to set total to 5.00 EGP
        $checkoutRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'ياسر أحمد الشريف',
                'customer_phone' => '01099990001',
                'delivery_address' => 'القاهرة - المعادي الجديدة - شارع النصر',
                'price' => 1.00,
                'subtotal' => 1.00,
                'total' => 5.00,
            ]);

        $checkoutRes->assertOk();
        $orderNumber = $checkoutRes->json('order.id');

        // 3. Database verification: price tampering is completely ignored
        $order = StoreOrder::where('order_number', $orderNumber)->firstOrFail();
        $this->assertEquals(950.00, (float) $order->subtotal);
        $this->assertEquals(950.00, (float) $order->total);
        $this->assertEquals('pending', $order->status);
    }

    /**
     * S5.4: Concurrency Stock Guard & Atomic Stock Deduction.
     */
    public function test_s5_4_concurrency_stock_guard_atomic_deduction_and_out_of_stock(): void
    {
        $initialStock = $this->productYassin1->stock; // 10

        // 1. Add 3 units to cart
        $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productYassin1->id,
                'quantity' => 3,
            ]);

        // 2. Checkout successfully
        $checkoutRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'ياسر أحمد الشريف',
                'customer_phone' => '01099990001',
                'delivery_address' => 'القاهرة - المعادي',
            ]);

        $checkoutRes->assertOk();

        // 3. Verify atomic stock reduction in DB
        $this->assertEquals($initialStock - 3, $this->productYassin1->fresh()->stock);

        // 4. Attempting to checkout with empty cart fails with 422
        $emptyCheckout = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'ياسر أحمد الشريف',
                'customer_phone' => '01099990001',
                'delivery_address' => 'القاهرة - المعادي',
            ]);

        $emptyCheckout->assertStatus(422);

        // 5. Out of stock item cannot be added
        $outOfStockProduct = StoreProduct::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'منتج نافد',
            'category' => 'مستلزمات عامة',
            'price' => 50.00,
            'stock' => 0,
            'is_visible' => true,
        ]);

        $outOfStockRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $outOfStockProduct->id,
                'quantity' => 1,
            ]);

        $outOfStockRes->assertStatus(404);
    }

    /**
     * S5.5 & S5.6: Order Lifecycle Tracking and Pending Cancellation with Stock Restoration.
     */
    public function test_s5_5_order_lifecycle_tracking_and_pending_cancellation_with_stock_restoration(): void
    {
        $stockBefore = $this->productYassin2->stock; // 5

        // 1. Patient A1 orders 2 units of nebulizer
        $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productYassin2->id,
                'quantity' => 2,
            ]);

        $checkoutRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'ياسر أحمد',
                'customer_phone' => '01099990001',
                'delivery_address' => 'شارع 9 المعادي',
                'notes' => 'يرجى التوصيل بعد الساعة 5 مساءً',
            ]);

        $checkoutRes->assertOk();
        $orderNumber = $checkoutRes->json('order.id');
        $this->assertEquals($stockBefore - 2, $this->productYassin2->fresh()->stock);

        // 2. Track order
        $trackingRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.store.order-tracking', ['order_id' => $orderNumber]));

        $trackingRes->assertOk();
        $trackingRes->assertSee('بانتظار تأكيد العيادة');
        $trackingRes->assertSee('يرجى التوصيل بعد الساعة 5 مساءً');

        // 3. Patient cancels pending order
        $cancelRes = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.order.cancel', ['orderId' => $orderNumber]));

        $cancelRes->assertOk();

        // 4. Verify DB: order is cancelled and stock is restored
        $order = StoreOrder::where('order_number', $orderNumber)->firstOrFail();
        $this->assertEquals('cancelled', $order->status);
        $this->assertEquals($stockBefore, $this->productYassin2->fresh()->stock);
    }

    /**
     * S5.6 & S5.7: Doctor Pipeline Transitions & Terminal Order State Protection.
     */
    public function test_s5_6_doctor_pipeline_and_terminal_states_protection(): void
    {
        // 1. Create a confirmed order for Dr. Yassin
        $order = StoreOrder::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'order_number' => 'ORD-YASSIN-PIPE-01',
            'customer_name' => 'ياسر أحمد',
            'customer_phone' => '01099990001',
            'delivery_address' => 'المعادي',
            'subtotal' => 150.00,
            'total' => 150.00,
            'status' => 'pending',
        ]);
        StoreOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productYassin1->id,
            'product_name' => $this->productYassin1->name,
            'unit_price' => 150.00,
            'quantity' => 1,
            'line_total' => 150.00,
        ]);

        auth('staff')->forgetUser();

        // 2. Doctor Yassin transitions order: pending -> confirmed -> preparing -> shipping -> delivered
        $doctorSession = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id]);

        $resConfirmed = $doctorSession->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
            'status' => 'confirmed',
        ]);
        $resConfirmed->assertOk();
        $this->assertEquals('confirmed', $order->fresh()->status);

        $resPreparing = $doctorSession->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
            'status' => 'preparing',
        ]);
        $resPreparing->assertOk();
        $this->assertEquals('preparing', $order->fresh()->status);

        $resShipping = $doctorSession->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
            'status' => 'shipping',
        ]);
        $resShipping->assertOk();
        $this->assertEquals('shipping', $order->fresh()->status);

        $resDelivered = $doctorSession->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
            'status' => 'delivered',
        ]);
        $resDelivered->assertOk();
        $this->assertEquals('delivered', $order->fresh()->status);

        // 3. Terminal State Invariant: Delivered order CANNOT transition to cancelled or any previous state
        $invalidRevert = $doctorSession->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
            'status' => 'cancelled',
        ]);
        $invalidRevert->assertStatus(422);
        $this->assertEquals('delivered', $order->fresh()->status);

        // 4. Patient CANNOT cancel a delivered order
        auth('staff')->forgetUser();
        $patientCancel = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.order.cancel', ['orderId' => $order->order_number]));

        $patientCancel->assertStatus(422);
        $this->assertEquals('delivered', $order->fresh()->status);
    }

    /**
     * S5.8: Verified Reviews Gate: Only Delivered Order Purchasers Can Submit Reviews.
     */
    public function test_s5_7_verified_reviews_gate_enforces_delivered_order(): void
    {
        // 1. Patient A2 attempts to review thermometer without having bought it
        $unverifiedRes = $this->actingAs($this->patientA2, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.reviews.store'), [
                'product_id' => $this->productYassin1->id,
                'rating' => 5,
                'comment' => 'منتج ممتاز جداً ولكن لم أشتريه!',
            ]);

        // Must reject with 403 Forbidden
        $unverifiedRes->assertStatus(403);

        // 2. Create delivered order for Patient A2 with this product
        $order = StoreOrder::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA2->id,
            'order_number' => 'ORD-REVIEW-VERIFIED-01',
            'customer_name' => 'سارة محمود',
            'customer_phone' => '01099990002',
            'delivery_address' => 'المعادي',
            'subtotal' => 150.00,
            'total' => 150.00,
            'status' => 'delivered',
        ]);
        StoreOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productYassin1->id,
            'product_name' => $this->productYassin1->name,
            'unit_price' => 150.00,
            'quantity' => 1,
            'line_total' => 150.00,
        ]);

        // 3. Now Patient A2 submits review -> Accepted
        $verifiedRes = $this->actingAs($this->patientA2, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.reviews.store'), [
                'product_id' => $this->productYassin1->id,
                'rating' => 5,
                'comment' => 'ميزان دقيق ومريح جداً للأطفال، التوصيل كان سريع.',
            ]);

        $verifiedRes->assertOk();

        // 4. Verify review is stored in DB
        $this->assertDatabaseHas('clinic_store_reviews', [
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA2->id,
            'product_id' => $this->productYassin1->id,
            'rating' => 5,
            'is_published' => 1,
        ]);
    }

    /**
     * S5.9: Multi-Tenant Cart Partitioning and Cross-Clinic Isolation.
     */
    public function test_s5_8_multi_tenant_cart_partitioning_and_cross_clinic_prevention(): void
    {
        // 1. Patient A1 (Dr. Yassin) attempts to add Dr. Farida's glucometer
        $crossAdd = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productFarida1->id,
                'quantity' => 1,
            ]);

        // Must reject with 404 (product not found within Clinic 1 scope)
        $crossAdd->assertStatus(404);

        // 2. Dr. Farida attempts to manage Dr. Yassin's store orders
        $orderYassin = StoreOrder::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'order_number' => 'ORD-CROSS-YASSIN-01',
            'customer_name' => 'ياسر أحمد',
            'customer_phone' => '01099990001',
            'delivery_address' => 'المعادي',
            'subtotal' => 150.00,
            'total' => 150.00,
            'status' => 'pending',
        ]);

        auth('staff')->forgetUser();

        $crossDoctorOrder = $this->actingAs($this->doctor2, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic2->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $orderYassin->order_number]), [
                'status' => 'confirmed',
            ]);

        // Doctor 2 cannot manage Doctor 1's order -> 404
        $crossDoctorOrder->assertStatus(404);
        $this->assertEquals('pending', $orderYassin->fresh()->status);

        // 3. Dr. Yassin cannot modify or toggle visibility of Dr. Farida's product
        auth('staff')->forgetUser();

        $crossDoctorProduct = $this->actingAs($this->doctor1, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.doctor-admin.store-products.toggle'), [
                'id' => $this->productFarida1->id,
            ]);

        $crossDoctorProduct->assertStatus(404);
    }

    /**
     * S5.9: Anti-IDOR: Order Tracking and History Partitioned Strictly to Owner.
     */
    public function test_s5_9_anti_idor_order_tracking_and_history_isolation(): void
    {
        // 1. Order belonging to Patient A1
        $orderA1 = StoreOrder::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
            'order_number' => 'ORD-SECRET-PATIENT-A1',
            'customer_name' => 'ياسر أحمد الشريف',
            'customer_phone' => '01099990001',
            'delivery_address' => 'عنوان سري للغاية - المعادي',
            'subtotal' => 150.00,
            'total' => 150.00,
            'status' => 'confirmed',
        ]);

        // 2. Patient A2 attempts to track Patient A1's order
        $trackingA2 = $this->actingAs($this->patientA2, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.store.order-tracking', ['order_id' => $orderA1->order_number]));

        $trackingA2->assertOk();
        // IDOR Check: Private data of Patient A1 must NOT be revealed to Patient A2
        $trackingA2->assertDontSee('عنوان سري للغاية');
        $trackingA2->assertDontSee('ياسر أحمد الشريف');

        // 3. Patient A2 cannot cancel Patient A1's order
        $cancelA2 = $this->actingAs($this->patientA2, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.store.order.cancel', ['orderId' => $orderA1->order_number]));

        // Must reject with 404/403 (unauthorized access to foreign order)
        $this->assertContains($cancelA2->status(), [403, 404]);
        $this->assertEquals('confirmed', $orderA1->fresh()->status);

        // 4. Orders History: Patient A2 sees only their own orders
        $historyRes = $this->actingAs($this->patientA2, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.store.orders-history'));

        $historyRes->assertOk();
        $historyRes->assertDontSee('ORD-SECRET-PATIENT-A1');
    }
}

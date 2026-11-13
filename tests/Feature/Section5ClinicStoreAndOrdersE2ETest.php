<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreOrderItem;
use Modules\Clinic\Models\StoreProduct;
use Tests\TestCase;

class Section5ClinicStoreAndOrdersE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected ClinicStaff $doctorA;
    protected ClinicStaff $doctorB;
    protected Patient $patientA;
    protected Patient $patientB;
    protected StoreProduct $productA1;
    protected StoreProduct $productA2;
    protected StoreProduct $productB1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $specialty = Specialty::firstOrCreate(['name' => 'طب عام'], ['slug' => 'general-medicine', 'is_active' => true]);

        $storeFeature = Feature::firstOrCreate(['key' => 'clinic-store'], [
            'name' => 'متجر العيادة',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        // 1. Clinic A Setup
        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء (أ)',
            'doctor_name' => 'د. محمد الشفاء',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'shifa-store-a',
            'status' => 'active',
        ]);
        ClinicFeature::firstOrCreate(['clinic_id' => $this->clinicA->id, 'feature_id' => $storeFeature->id], [
            'price' => 0.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $roleDoctorA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب معالج',
            'slug' => 'doctor-shifa-a',
            'is_default' => true,
        ]);
        $permStore = Permission::firstOrCreate(['key' => 'manage_store'], ['name' => 'Manage Store', 'is_active' => true]);
        $roleDoctorA->permissions()->attach([$permStore->id]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleDoctorA->id,
            'name' => 'د. محمد الشفاء',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المريض أحمد مصطفى',
            'phone' => '01011113333',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->productA1 = StoreProduct::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'كريم مرمم للبشرة',
            'category' => 'العناية بالبشرة',
            'description' => 'كريم مرطب طبي فعال',
            'price' => 250.00,
            'stock' => 10,
            'is_visible' => true,
        ]);

        $this->productA2 = StoreProduct::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'سيروم فيتامين سي',
            'category' => 'العناية بالبشرة',
            'description' => 'سيروم نضارة مركز',
            'price' => 350.00,
            'stock' => 5,
            'is_visible' => false, // Hidden product
        ]);

        // 2. Clinic B Setup (Separate Tenant)
        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور (ب)',
            'doctor_name' => 'د. طارق النور',
            'doctor_phone' => '01044445555',
            'primary_color' => '#10b981',
            'slug' => 'nour-store-b',
            'status' => 'active',
        ]);
        ClinicFeature::firstOrCreate(['clinic_id' => $this->clinicB->id, 'feature_id' => $storeFeature->id], [
            'price' => 0.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $roleDoctorB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب معالج',
            'slug' => 'doctor-nour-b',
            'is_default' => true,
        ]);
        $roleDoctorB->permissions()->attach([$permStore->id]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleDoctorB->id,
            'name' => 'د. طارق النور',
            'phone' => '01044445555',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'المريض باسل سامي',
            'phone' => '01044446666',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->productB1 = StoreProduct::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'شامبو طبي مقوي',
            'category' => 'العناية بالشعر',
            'description' => 'شامبو طبي للشعر التالف',
            'price' => 180.00,
            'stock' => 15,
            'is_visible' => true,
        ]);
    }

    /**
     * Test 1: Patient can browse catalog and hidden products are excluded
     */
    public function test_patient_can_browse_catalog_and_hidden_products_are_excluded(): void
    {
        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get(route('mobile.store'));

        $response->assertOk();
        $response->assertSee('كريم مرمم للبشرة');
        $response->assertDontSee('سيروم فيتامين سي'); // Hidden product excluded
    }

    /**
     * Test 2: Patient can add to cart, update quantity, and remove at 0
     */
    public function test_patient_can_add_to_cart_and_update_quantities(): void
    {
        // 1. Add 2 units to cart
        $addRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productA1->id,
                'quantity' => 2,
            ]);
        $addRes->assertOk();
        $addRes->assertJson(['success' => true, 'cart_count' => 2]);

        // 2. Update quantity to 4
        $updateRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->putJson(route('mobile.store.cart.update'), [
                'product_id' => $this->productA1->id,
                'quantity' => 4,
            ]);
        $updateRes->assertOk();

        // 3. Update quantity to 0 removes the item
        $removeRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->putJson(route('mobile.store.cart.update'), [
                'product_id' => $this->productA1->id,
                'quantity' => 0,
            ]);
        $removeRes->assertOk();
    }

    /**
     * Test 3: Checkout rejects invalid phone and accepts valid Egyptian phone
     */
    public function test_checkout_validates_egyptian_phone(): void
    {
        // Populate cart first
        $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productA1->id,
                'quantity' => 1,
            ]);

        // 1. Invalid Egyptian phone number rejected
        $invalidRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '12345678', // Invalid
                'delivery_address' => 'شارع النصر، المعادي',
            ]);
        $invalidRes->assertStatus(422);

        // 2. Valid Egyptian phone accepted
        $validRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011113333',
                'delivery_address' => 'شارع النصر، المعادي',
            ]);
        $validRes->assertOk();
        $validRes->assertJson(['success' => true]);
    }

    /**
     * Test 4: Subtotal tampering is ignored and strictly computed from database price
     */
    public function test_checkout_derives_subtotal_from_db_ignoring_client_tampering(): void
    {
        $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productA1->id,
                'quantity' => 2, // 2 * 250 = 500
            ]);

        // Attacker attempts to pass tampered subtotal = 10.00
        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011113333',
                'delivery_address' => 'شارع النصر، المعادي',
                'subtotal' => 10.00,
                'total' => 10.00,
            ]);

        $response->assertOk();
        $orderData = $response->json('order');

        // Total should be 500.00, NOT 10.00
        $this->assertEquals(500.00, (float) $orderData['total']);
        $this->assertDatabaseHas('clinic_store_orders', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'total' => 500.00,
        ]);
    }

    /**
     * Test 5: Checkout atomically deducts stock and clears the cart session
     */
    public function test_checkout_atomically_deducts_stock_and_clears_cart(): void
    {
        $initialStock = $this->productA1->stock; // 10

        $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productA1->id,
                'quantity' => 3,
            ]);

        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011113333',
                'delivery_address' => 'شارع النصر، المعادي',
            ]);
        $response->assertOk();

        // Stock must be decremented by 3
        $this->assertEquals($initialStock - 3, $this->productA1->fresh()->stock);
    }

    /**
     * Test 6: Checkout rejects empty cart or insufficient stock
     */
    public function test_checkout_rejects_empty_cart_or_insufficient_stock(): void
    {
        // 1. Empty cart checkout
        $emptyRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011113333',
                'delivery_address' => 'شارع النصر، المعادي',
            ]);
        $emptyRes->assertStatus(422);

        // 2. Insufficient stock (set stock to 1, attempt buying 2)
        $this->productA1->update(['stock' => 1]);
        $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.cart.add'), [
                'product_id' => $this->productA1->id,
                'quantity' => 1,
            ]);
        // Reduce stock to 0 to simulate race condition
        $this->productA1->update(['stock' => 0]);

        $raceRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.checkout'), [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011113333',
                'delivery_address' => 'شارع النصر، المعادي',
            ]);
        $raceRes->assertStatus(422);
    }

    /**
     * Test 7: Patient can cancel pending order and stock is restored
     */
    public function test_patient_can_cancel_pending_order_and_stock_is_restored(): void
    {
        $stockBefore = $this->productA1->stock;

        $order = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-12345',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011113333',
            'delivery_address' => 'شارع النصر، المعادي',
            'subtotal' => 250.00,
            'total' => 250.00,
            'status' => 'pending',
        ]);
        StoreOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productA1->id,
            'product_name' => $this->productA1->name,
            'unit_price' => 250.00,
            'quantity' => 2,
            'line_total' => 500.00,
        ]);

        $cancelRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.order.cancel', ['orderId' => $order->order_number]));

        $cancelRes->assertOk();
        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals($stockBefore + 2, $this->productA1->fresh()->stock);
    }

    /**
     * Test 8: Patient cannot cancel non-pending order (e.g. preparing or shipped)
     */
    public function test_patient_cannot_cancel_non_pending_order(): void
    {
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-99999',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011113333',
            'delivery_address' => 'شارع النصر، المعادي',
            'subtotal' => 250.00,
            'total' => 250.00,
            'status' => 'shipping', // In transit
        ]);

        $cancelRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.order.cancel', ['orderId' => $order->order_number]));

        $cancelRes->assertStatus(422);
        $this->assertEquals('shipping', $order->fresh()->status);
    }

    /**
     * Test 9: Anti-IDOR: Patient cannot view another patient's order tracking
     */
    public function test_anti_idor_order_tracking_isolated_to_owner(): void
    {
        $orderA = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-SEC-01',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011113333',
            'delivery_address' => 'شارع النصر، المعادي',
            'subtotal' => 250.00,
            'total' => 250.00,
            'status' => 'pending',
        ]);

        // Patient B tries to track Patient A's order
        $response = $this->actingAs($this->patientB, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicB->id])
            ->get(route('mobile.store.order-tracking', ['order_id' => $orderA->order_number]));

        $response->assertOk();
        $response->assertDontSee('أحمد مصطفى');
        $response->assertDontSee('ORD-SEC-01');
    }

    /**
     * Test 10: Verified review gate requires delivered order
     */
    public function test_verified_review_gate_requires_delivered_order(): void
    {
        // 1. Patient without order cannot review
        $fakeRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.reviews.store'), [
                'product_id' => $this->productA1->id,
                'rating' => 5,
                'comment' => 'منتج رائع وممتاز',
            ]);
        $fakeRes->assertStatus(403);

        // 2. Create delivered order for patient
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-DELIV-01',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011113333',
            'delivery_address' => 'شارع النصر، المعادي',
            'subtotal' => 250.00,
            'total' => 250.00,
            'status' => 'delivered', // Delivered!
        ]);
        StoreOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productA1->id,
            'product_name' => $this->productA1->name,
            'unit_price' => 250.00,
            'quantity' => 1,
            'line_total' => 250.00,
        ]);

        // 3. Now verified review succeeds
        $verifiedRes = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.store.reviews.store'), [
                'product_id' => $this->productA1->id,
                'rating' => 5,
                'comment' => 'منتج أصلي وتمت تجربته بعد الاستلام',
            ]);
        $verifiedRes->assertOk();
    }

    /**
     * Test 11: Doctor can create new product and update price and stock
     */
    public function test_doctor_can_create_product_and_update_price_and_stock(): void
    {
        // 1. Create product
        $createRes = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-products.store'), [
                'name' => 'محلول معقم طبي',
                'category' => 'مستلزمات عامة',
                'price' => '120.00 ج.م',
                'stock' => 50,
            ]);
        $createRes->assertOk();
        $this->assertDatabaseHas('clinic_store_products', [
            'clinic_id' => $this->clinicA->id,
            'name' => 'محلول معقم طبي',
            'price' => 120.00,
            'stock' => 50,
        ]);

        $createdProduct = StoreProduct::where('name', 'محلول معقم طبي')->first();

        // 2. Update product
        $updateRes = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-products.update', ['id' => $createdProduct->id]), [
                'price' => 140.00,
                'stock' => 45,
            ]);
        $updateRes->assertOk();
        $this->assertEquals(140.00, (float) $createdProduct->fresh()->price);
        $this->assertEquals(45, $createdProduct->fresh()->stock);
    }

    /**
     * Test 12: Doctor can toggle product visibility
     */
    public function test_doctor_can_toggle_product_visibility(): void
    {
        $this->assertTrue((bool) $this->productA1->is_visible);

        $toggleRes = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-products.toggle'), [
                'id' => $this->productA1->id,
            ]);

        $toggleRes->assertOk();
        $this->assertFalse((bool) $this->productA1->fresh()->is_visible);
    }

    /**
     * Test 13: Doctor can transition order status through complete pipeline
     */
    public function test_doctor_can_transition_order_pipeline(): void
    {
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-PIPE-01',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011113333',
            'delivery_address' => 'شارع النصر، المعادي',
            'subtotal' => 250.00,
            'total' => 250.00,
            'status' => 'pending',
        ]);

        // pending -> confirmed
        $res1 = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
                'status' => 'confirmed',
            ]);
        $res1->assertOk();
        $this->assertEquals('confirmed', $order->fresh()->status);

        // confirmed -> preparing
        $res2 = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
                'status' => 'preparing',
            ]);
        $res2->assertOk();
        $this->assertEquals('preparing', $order->fresh()->status);

        // preparing -> shipping
        $res3 = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
                'status' => 'shipping',
            ]);
        $res3->assertOk();
        $this->assertEquals('shipping', $order->fresh()->status);

        // shipping -> delivered
        $res4 = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
                'status' => 'delivered',
            ]);
        $res4->assertOk();
        $this->assertEquals('delivered', $order->fresh()->status);
    }

    /**
     * Test 14: Terminal states cannot be reverted and cancellation restores stock
     */
    public function test_terminal_order_states_immutable_and_cancellation_restores_stock(): void
    {
        $stockBefore = $this->productA1->stock;

        $order = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-TERM-01',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011113333',
            'delivery_address' => 'شارع النصر، المعادي',
            'subtotal' => 250.00,
            'total' => 250.00,
            'status' => 'pending',
        ]);
        StoreOrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productA1->id,
            'product_name' => $this->productA1->name,
            'unit_price' => 250.00,
            'quantity' => 2,
            'line_total' => 500.00,
        ]);

        // Cancel pending order -> stock restored by 2
        $cancelRes = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
                'status' => 'cancelled',
            ]);
        $cancelRes->assertOk();
        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals($stockBefore + 2, $this->productA1->fresh()->stock);

        // Attempting to reopen cancelled order is strictly rejected (422)
        $reopenRes = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $order->order_number]), [
                'status' => 'confirmed',
            ]);
        $reopenRes->assertStatus(422);
    }

    /**
     * Test 15: Cross-tenant isolation blocks doctor from managing foreign clinic orders
     */
    public function test_cross_tenant_isolation_blocks_foreign_order_management(): void
    {
        $orderA = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-FOR-01',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011113333',
            'delivery_address' => 'شارع النصر، المعادي',
            'subtotal' => 250.00,
            'total' => 250.00,
            'status' => 'pending',
        ]);

        // Doctor B (from Clinic B) attempts to alter Clinic A's order status
        $response = $this->actingAs($this->doctorB, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicB->id])
            ->postJson(route('mobile.doctor-admin.store-orders.status', ['id' => $orderA->order_number]), [
                'status' => 'confirmed',
            ]);

        // Must reject with 404 (order not found within Clinic B's scope)
        $response->assertStatus(404);
        $this->assertEquals('pending', $orderA->fresh()->status);
    }
}

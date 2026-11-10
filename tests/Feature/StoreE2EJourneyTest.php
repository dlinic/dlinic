<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreProduct;
use Tests\TestCase;

class StoreE2EJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicWithStore;

    protected Clinic $clinicWithoutStore;

    protected ClinicStaff $doctorStaff;

    protected Patient $patient;

    protected StoreProduct $productA;

    protected StoreProduct $productB;

    protected Feature $storeFeature;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال والحديثي الولادة',
            'is_active' => true,
        ]);

        // 1. عيادة مشتركة في ميزة المتجر
        $this->clinicWithStore = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مجمع النخبة الطبي للأطفال',
            'doctor_name' => 'د. حازم القاضي',
            'doctor_phone' => '01055556666',
            'primary_color' => '#0d9488',
            'slug' => 'el-nokhba-pediatrics',
            'status' => 'active',
        ]);

        // 2. عيادة غير مشتركة في ميزة المتجر
        $this->clinicWithoutStore = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء العامة',
            'doctor_name' => 'د. سمير رشاد',
            'doctor_phone' => '01077778888',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-shifa-general',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinicWithStore->id,
            'name' => 'طبيب',
            'slug' => 'doctor',
            'is_default' => true,
        ]);

        $this->doctorStaff = ClinicStaff::create([
            'clinic_id' => $this->clinicWithStore->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. حازم القاضي',
            'phone' => '01055556666',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinicWithStore->id,
            'name' => 'أحمد مصطفى كامل',
            'phone' => '01012345678',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1992-05-15',
            'is_active' => true,
        ]);

        // تفعيل ميزة المتجر للعيادة الأولى فقط
        $this->storeFeature = Feature::firstOrCreate(
            ['key' => 'clinic-store'],
            ['name' => 'متجر العيادة والمستلزمات الطبية', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicWithStore->id, 'feature_id' => $this->storeFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );

        $this->productA = StoreProduct::create([
            'clinic_id' => $this->clinicWithStore->id,
            'name' => 'جهاز استنشاق البخار نيبولايزر',
            'category' => 'أجهزة التنفس',
            'description' => 'جهاز نيبولايزر صامت للأطفال والرضع مع قناع سيليكون طبي.',
            'price' => 850.00,
            'stock' => 10,
            'features' => ['صامت تماماً', 'قناع للأطفال والرضع'],
            'is_visible' => true,
        ]);

        $this->productB = StoreProduct::create([
            'clinic_id' => $this->clinicWithStore->id,
            'name' => 'ترمومتر رقمي بالأشعة تحت الحمراء',
            'category' => 'أجهزة القياس',
            'description' => 'قياس حرارة الجبهة بدون تلامس خلال ثانية واحدة.',
            'price' => 450.00,
            'stock' => 5,
            'features' => ['قراءة خلال ثانية', 'شاشة مضيئة ثلاثية الألوان'],
            'is_visible' => true,
        ]);
    }

    /**
     * المسار الأول: التحقق الصارم من حارس ميزة المتجر (Feature Gate)
     */
    public function test_feature_gate_blocks_store_for_unsubscribed_clinics(): void
    {
        // العيادة المشتركة تدخل المتجر بنجاح
        $responseSub = $this->get('/mobile/store?clinic_id='.$this->clinicWithStore->id);
        $responseSub->assertOk();
        $responseSub->assertSee('مجمع النخبة الطبي للأطفال');
        $responseSub->assertSee('د. حازم القاضي');
        $responseSub->assertSee('جهاز استنشاق البخار نيبولايزر');

        // العيادة غير المشتركة تحظر من الدخول
        $responseUnsub = $this->get('/mobile/store?clinic_id='.$this->clinicWithoutStore->id);
        $responseUnsub->assertStatus(403);
    }

    /**
     * المسار الثاني: تصفح المنتجات وفلترة التصنيفات واستبعاد المنتجات المخفية
     */
    public function test_patient_browses_catalog_and_filters_categories(): void
    {
        // إنشاء منتج مخفي للتأكد من عدم ظهوره
        StoreProduct::create([
            'clinic_id' => $this->clinicWithStore->id,
            'name' => 'منتج تجريبي مخفي',
            'category' => 'أجهزة التنفس',
            'price' => 100.00,
            'stock' => 10,
            'is_visible' => false,
        ]);

        $response = $this->get('/mobile/store?clinic_id='.$this->clinicWithStore->id);
        $response->assertOk();
        $response->assertSee('جهاز استنشاق البخار نيبولايزر');
        $response->assertSee('ترمومتر رقمي بالأشعة تحت الحمراء');
        $response->assertDontSee('منتج تجريبي مخفي');
    }

    /**
     * المسار الثالث: فحص تفاصيل المنتج وإضافته للسلة
     */
    public function test_patient_views_product_details_and_adds_to_cart(): void
    {
        $response = $this->get('/mobile/store/product/'.$this->productA->id.'?clinic_id='.$this->clinicWithStore->id);
        $response->assertOk();
        $response->assertSee($this->productA->name);
        $response->assertSee('850');
        $response->assertSee('أجهزة التنفس');

        // إضافة المنتج للسلة
        $addResponse = $this->actingAs($this->patient, 'patient')
            ->postJson('/mobile/store/cart/items', [
                'clinic_id' => $this->clinicWithStore->id,
                'product_id' => $this->productA->id,
                'quantity' => 2,
            ]);

        $addResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cart_count', 2);
    }

    /**
     * المسار الرابع: استعراض السلة وتحديث الكميات وحساب الإجمالي
     */
    public function test_cart_quantity_updates_and_calculates_total(): void
    {
        // إضافة منتجين للسلة
        $this->actingAs($this->patient, 'patient')->postJson('/mobile/store/cart/items', [
            'clinic_id' => $this->clinicWithStore->id,
            'product_id' => $this->productA->id,
            'quantity' => 1,
        ]);
        $this->actingAs($this->patient, 'patient')->postJson('/mobile/store/cart/items', [
            'clinic_id' => $this->clinicWithStore->id,
            'product_id' => $this->productB->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/store/cart?clinic_id='.$this->clinicWithStore->id);

        $response->assertOk();
        $response->assertSee($this->productA->name);
        $response->assertSee($this->productB->name);
        // الإجمالي: 850 + 450 = 1300
        $response->assertSee('1,300');
    }

    /**
     * المسار الخامس: إتمام الشراء والطلب الذري مع خصم المخزون
     */
    public function test_complete_checkout_journey_creates_order_and_decrements_inventory(): void
    {
        $initialStock = $this->productA->stock; // 10

        // إضافة 3 قطع للسلة
        $this->actingAs($this->patient, 'patient')->postJson('/mobile/store/cart/items', [
            'clinic_id' => $this->clinicWithStore->id,
            'product_id' => $this->productA->id,
            'quantity' => 3,
        ]);

        // تنفيذ الشراء
        $checkoutResponse = $this->actingAs($this->patient, 'patient')
            ->postJson('/mobile/store/checkout', [
                'clinic_id' => $this->clinicWithStore->id,
                'customer_name' => 'أحمد مصطفى كامل',
                'customer_phone' => '01012345678',
                'delivery_address' => 'شارع عباس العقاد، مدينة نصر، القاهرة',
            ]);

        $checkoutResponse->assertOk()
            ->assertJsonPath('success', true);

        // التحقق من إنشاء الطلب في قاعدة البيانات
        $order = StoreOrder::where('clinic_id', $this->clinicWithStore->id)
            ->where('patient_id', $this->patient->id)
            ->first();

        $this->assertNotNull($order);
        $this->assertSame('pending', $order->status);
        $this->assertSame('cash_on_delivery', $order->payment_method);
        $this->assertEquals(2550.00, (float) $order->total); // 850 * 3 = 2550

        // التحقق من خصم المخزون ذرياً: 10 - 3 = 7
        $this->productA->refresh();
        $this->assertSame($initialStock - 3, $this->productA->stock);
    }

    /**
     * المسار السادس: صفحة تتبع الطلب ومراحله الزمنية
     */
    public function test_order_tracking_screen_renders_order_milestones_and_items(): void
    {
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicWithStore->id,
            'patient_id' => $this->patient->id,
            'order_number' => 'ORD-TRACK-101',
            'customer_name' => 'أحمد مصطفى كامل',
            'customer_phone' => '01012345678',
            'delivery_address' => 'القاهرة - المعادي',
            'subtotal' => 850.00,
            'shipping' => 0.00,
            'total' => 850.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'confirmed',
        ]);

        $order->items()->create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'unit_price' => 850.00,
            'quantity' => 1,
            'line_total' => 850.00,
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/store/order-tracking?order_id='.$order->order_number.'&clinic_id='.$this->clinicWithStore->id);

        $response->assertOk();
        $response->assertSee('ORD-TRACK-101');
        $response->assertSee('حالة الطلب');
        $response->assertSee('المعادي');
        $response->assertSee($this->productA->name);
    }

    /**
     * المسار السابع: لوحة إدارة الطبيب لطلبات الشحن والتسليم
     */
    public function test_doctor_admin_views_store_orders_dashboard(): void
    {
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicWithStore->id,
            'patient_id' => $this->patient->id,
            'order_number' => 'ORD-DOC-202',
            'customer_name' => 'مريض تجريبي',
            'customer_phone' => '01011112222',
            'delivery_address' => 'مصر الجديدة',
            'subtotal' => 450.00,
            'shipping' => 0.00,
            'total' => 450.00,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->doctorStaff, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicWithStore->id,
                'active_doctor_id' => $this->doctorStaff->id,
            ])
            ->get(route('mobile.doctor-admin.store-orders'));

        $response->assertOk();
        $response->assertSee('طلبات المتجر والمستلزمات');
        $response->assertSee('ORD-DOC-202');
        $response->assertSee('مريض تجريبي');
        $response->assertSee('مصر الجديدة');
    }

    /**
     * المسار الثامن: تقدم حالة الطلب عبر دورة الحياة من قبل الطبيب
     */
    public function test_doctor_admin_advances_order_through_fulfillment_lifecycle(): void
    {
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicWithStore->id,
            'patient_id' => $this->patient->id,
            'order_number' => 'ORD-LIFECYCLE-303',
            'customer_name' => 'عميل الاختبار',
            'customer_phone' => '01099998888',
            'delivery_address' => 'الجيزة - الدقي',
            'subtotal' => 850.00,
            'total' => 850.00,
            'status' => 'pending',
        ]);

        $staffActor = $this->actingAs($this->doctorStaff, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicWithStore->id,
                'active_doctor_id' => $this->doctorStaff->id,
            ]);

        // 1. pending -> confirmed
        $res1 = $staffActor->postJson('/mobile/doctor-admin/store-orders/'.$order->order_number.'/status', [
            'status' => 'confirmed',
        ]);
        $res1->assertOk()->assertJsonPath('success', true);
        $this->assertSame('confirmed', $order->fresh()->status);

        // 2. confirmed -> preparing
        $res2 = $staffActor->postJson('/mobile/doctor-admin/store-orders/'.$order->order_number.'/status', [
            'status' => 'preparing',
        ]);
        $res2->assertOk()->assertJsonPath('success', true);
        $this->assertSame('preparing', $order->fresh()->status);

        // 3. preparing -> shipping
        $res3 = $staffActor->postJson('/mobile/doctor-admin/store-orders/'.$order->order_number.'/status', [
            'status' => 'shipping',
        ]);
        $res3->assertOk()->assertJsonPath('success', true);
        $this->assertSame('shipping', $order->fresh()->status);

        // 4. shipping -> delivered
        $res4 = $staffActor->postJson('/mobile/doctor-admin/store-orders/'.$order->order_number.'/status', [
            'status' => 'delivered',
        ]);
        $res4->assertOk()->assertJsonPath('success', true);
        $this->assertSame('delivered', $order->fresh()->status);
    }

    /**
     * المسار التاسع: إلغاء الطلب يعيد المخزون للمنتجات تلقائياً
     */
    public function test_cancelling_order_restores_product_stock(): void
    {
        $initialStock = $this->productA->stock; // 10

        // طلب قطعتين
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicWithStore->id,
            'patient_id' => $this->patient->id,
            'order_number' => 'ORD-CANCEL-404',
            'customer_name' => 'عميل الإلغاء',
            'customer_phone' => '01000001111',
            'delivery_address' => 'الإسكندرية',
            'subtotal' => 1700.00,
            'total' => 1700.00,
            'status' => 'pending',
        ]);

        $order->items()->create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'unit_price' => 850.00,
            'quantity' => 2,
            'line_total' => 1700.00,
        ]);

        $this->productA->decrement('stock', 2);
        $this->assertSame($initialStock - 2, $this->productA->fresh()->stock);

        // قيام الطبيب بإلغاء الطلب
        $response = $this->actingAs($this->doctorStaff, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicWithStore->id,
                'active_doctor_id' => $this->doctorStaff->id,
            ])
            ->postJson('/mobile/doctor-admin/store-orders/'.$order->order_number.'/status', [
                'status' => 'cancelled',
            ]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertSame('cancelled', $order->fresh()->status);

        // استعادة المخزون: 8 + 2 = 10
        $this->assertSame($initialStock, $this->productA->fresh()->stock);
    }

    /**
     * المسار العاشر: سجل مشتريات وطلبات المريض السابقة
     */
    public function test_patient_orders_history_archive_shows_completed_orders(): void
    {
        StoreOrder::create([
            'clinic_id' => $this->clinicWithStore->id,
            'patient_id' => $this->patient->id,
            'order_number' => 'ORD-HIST-505',
            'customer_name' => 'أحمد مصطفى كامل',
            'customer_phone' => '01012345678',
            'delivery_address' => 'مدينة نصر',
            'subtotal' => 850.00,
            'total' => 850.00,
            'status' => 'delivered',
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/store/orders-history?clinic_id='.$this->clinicWithStore->id);

        $response->assertOk();
        $response->assertSee('ORD-HIST-505');
        $response->assertSee('سجل طلباتي ومشترياتي');
        $response->assertSee('تم التسليم');
    }
}

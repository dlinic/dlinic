<?php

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
use Modules\Clinic\Models\StoreProduct;
use Tests\TestCase;

class StoreAdversarialSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected ClinicStaff $doctorStaffA;

    protected ClinicStaff $doctorStaffB;

    protected Patient $patientA;

    protected Patient $patientB;

    protected StoreProduct $productA;

    protected StoreProduct $productB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $specialty = Specialty::firstOrCreate(['name' => 'طب عام'], ['slug' => 'general-medicine', 'is_active' => true]);

        // 1. Ensure clinic-store feature exists
        $feature = Feature::firstOrCreate(
            ['key' => 'clinic-store'],
            ['name' => 'Clinic Store', 'description' => 'Online store for clinic products and medical items', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );

        // 2. Setup Clinic A
        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشروق الطبية (أ)',
            'doctor_name' => 'د. محمد الشروق',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0d9488',
            'slug' => 'el-shorouk-a',
            'status' => 'active',
        ]);
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicA->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now(), 'configured_at' => now()]
        );

        $roleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب',
            'slug' => 'doctor-a',
            'is_default' => true,
        ]);

        $this->doctorStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleA->id,
            'name' => 'د. محمد الشروق',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المريض أ - أحمد',
            'phone' => '01011111111',
            'is_active' => true,
        ]);

        // 3. Setup Clinic B
        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النيل الطبية (ب)',
            'doctor_name' => 'د. هاني النيل',
            'doctor_phone' => '01033334444',
            'primary_color' => '#1e3a8a',
            'slug' => 'el-nile-b',
            'status' => 'active',
        ]);
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicB->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now(), 'configured_at' => now()]
        );

        $roleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب',
            'slug' => 'doctor-b',
            'is_default' => true,
        ]);

        $this->doctorStaffB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleB->id,
            'name' => 'د. هاني النيل',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'المريض ب - كريم',
            'phone' => '01022222222',
            'is_active' => true,
        ]);

        // 4. Products in Clinic A and Clinic B
        $this->productA = StoreProduct::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'جهاز ضغط إلكتروني - عيادة أ',
            'category' => 'أجهزة طبية',
            'price' => 750.00,
            'stock' => 5,
            'is_visible' => true,
        ]);

        $this->productB = StoreProduct::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'مكمل فيتامين د - عيادة ب',
            'category' => 'فيتامينات',
            'price' => 200.00,
            'stock' => 10,
            'is_visible' => true,
        ]);
    }

    public function test_store_rejects_conflicting_workspace_selection(): void
    {
        $this->actingAs($this->patientA, 'patient')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get('/mobile/store/cart?clinic_id='.$this->clinicB->id)
            ->assertForbidden();

        $this->assertEquals($this->clinicA->id, session('active_clinic_id'));
    }

    /**
     * 1. فحص منع IDOR: المريض ب لا يمكنه تتبع أو قراءة طلب المريض أ
     */
    public function test_idor_prevention_patient_cannot_view_another_patients_order_tracking(): void
    {
        $orderA = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-SEC-PATIENT-A',
            'customer_name' => 'أحمد مصطفى كمال',
            'customer_phone' => '01011111111',
            'delivery_address' => 'مدينة نصر - القاهرة - عنوان سري',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'confirmed',
        ]);

        $orderA->items()->create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'unit_price' => 750.00,
            'quantity' => 1,
            'line_total' => 750.00,
        ]);

        // المريض ب يحاول الوصول لتتبع طلب المريض أ بواسطة رقم الطلب
        $responseByOrderNumber = $this->actingAs($this->patientB, 'patient')
            ->get('/mobile/store/order-tracking?order_id='.$orderA->order_number.'&clinic_id='.$this->clinicA->id);

        $responseByOrderNumber->assertForbidden();
        $responseByOrderNumber->assertDontSee('ORD-SEC-PATIENT-A');
        $responseByOrderNumber->assertDontSee('عنوان سري');
        $responseByOrderNumber->assertDontSee('أحمد مصطفى كمال');

        // وبالمثل باستخدام المعرف الرقمي ID
        $responseById = $this->actingAs($this->patientB, 'patient')
            ->get('/mobile/store/order-tracking?order_id='.$orderA->id.'&clinic_id='.$this->clinicA->id);

        $responseById->assertForbidden();
        $responseById->assertDontSee('ORD-SEC-PATIENT-A');
        $responseById->assertDontSee('عنوان سري');
    }

    /**
     * 2. فحص منع تسريب سجل الطلبات (Orders History Isolation)
     */
    public function test_idor_prevention_orders_history_strictly_scoped_to_authenticated_patient(): void
    {
        $orderA = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-HISTORY-A',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011111111',
            'delivery_address' => 'عنوان أ',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'delivered',
        ]);

        $patientBInClinicA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المريض ب لنفس العيادة',
            'phone' => '01099999999',
            'is_active' => true,
        ]);

        $orderB = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $patientBInClinicA->id,
            'order_number' => 'ORD-HISTORY-B',
            'customer_name' => 'كريم سالم',
            'customer_phone' => '01099999999',
            'delivery_address' => 'عنوان ب',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'delivered',
        ]);

        $response = $this->actingAs($patientBInClinicA, 'patient')
            ->get('/mobile/store/orders-history?clinic_id='.$this->clinicA->id);

        $response->assertOk();
        $response->assertSee('ORD-HISTORY-B');
        $response->assertDontSee('ORD-HISTORY-A');
    }

    /**
     * 3. عزل العيادات (Multi-Tenant Isolation): طبيب عيادة ب لا يمكنه تعديل طلبات عيادة أ
     */
    public function test_multi_tenant_isolation_doctor_cannot_manage_orders_of_another_clinic(): void
    {
        $orderA = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-TENANT-A',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011111111',
            'delivery_address' => 'عنوان أ',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        // طبيب عيادة ب يحاول تحديث حالة طلب عيادة أ عبر الـ API
        $response = $this->actingAs($this->doctorStaffB, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicB->id,
                'active_doctor_id' => $this->doctorStaffB->id,
            ])
            ->postJson("/mobile/doctor-admin/store-orders/{$orderA->order_number}/status", [
                'status' => 'confirmed',
            ]);

        // يجب أن يرفض النظام العملية بكود 404 لعدم وجود الطلب ضمن نطاق عيادة ب
        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
        ]);

        // التأكد من أن حالة الطلب في قاعدة البيانات لم تتغير مطلقاً
        $orderA->refresh();
        $this->assertEquals('pending', $orderA->status);
    }

    /**
     * 4. قفل الحالات النهائية: منع تغيير حالة الطلب المسلم (Delivered)
     */
    public function test_terminal_state_immutability_delivered_order_cannot_be_reverted_or_cancelled(): void
    {
        $deliveredOrder = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-DELIVERED-LOCKED',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011111111',
            'delivery_address' => 'عنوان أ',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'paid',
            'status' => 'delivered',
        ]);

        // محاولة إلغاء الطلب بعد تسليمه
        $cancelResponse = $this->actingAs($this->doctorStaffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorStaffA->id,
            ])
            ->postJson("/mobile/doctor-admin/store-orders/{$deliveredOrder->order_number}/status", [
                'status' => 'cancelled',
            ]);

        $cancelResponse->assertStatus(422);
        $cancelResponse->assertJson([
            'success' => false,
            'message' => 'لا يمكن نقل الطلب من حالته الحالية إلى الحالة المطلوبة.',
        ]);

        // محاولة إرجاع الطلب إلى قيد التجهيز
        $preparingResponse = $this->actingAs($this->doctorStaffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorStaffA->id,
            ])
            ->postJson("/mobile/doctor-admin/store-orders/{$deliveredOrder->order_number}/status", [
                'status' => 'preparing',
            ]);

        $preparingResponse->assertStatus(422);

        $deliveredOrder->refresh();
        $this->assertEquals('delivered', $deliveredOrder->status);
    }

    /**
     * 5. قفل الحالات النهائية: منع إعادة فتح الطلب الملغي (Cancelled)
     */
    public function test_terminal_state_immutability_cancelled_order_cannot_be_reopened(): void
    {
        $cancelledOrder = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-CANCELLED-LOCKED',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011111111',
            'delivery_address' => 'عنوان أ',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorStaffA->id,
            ])
            ->postJson("/mobile/doctor-admin/store-orders/{$cancelledOrder->order_number}/status", [
                'status' => 'confirmed',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'لا يمكن نقل الطلب من حالته الحالية إلى الحالة المطلوبة.',
        ]);

        $cancelledOrder->refresh();
        $this->assertEquals('cancelled', $cancelledOrder->status);
    }

    /**
     * 6. حماية نفاد المخزون ومنع الشراء بكمية تفوق الرصيد المتاح (Concurrency / Stock Race Condition)
     */
    public function test_insufficient_stock_rejects_checkout(): void
    {
        $lowStockProduct = StoreProduct::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'جهاز بخار تنفسي محدود المخزون',
            'category' => 'أجهزة',
            'price' => 500.00,
            'stock' => 2,
            'is_visible' => true,
        ]);

        // المريض أ يضيف 2 للسلة
        $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/cart/items', [
                'product_id' => $lowStockProduct->id,
                'quantity' => 2,
                'clinic_id' => $this->clinicA->id,
            ]);

        // قبل أن يكمل الدفع، تم استهلاك المخزون وأصبح المتاح 1 فقط
        $lowStockProduct->update(['stock' => 1]);

        // المريض يحاول إتمام الشراء بكمية 2
        $response = $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/checkout', [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011111111',
                'delivery_address' => 'القاهرة - المعادي',
                'clinic_id' => $this->clinicA->id,
            ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('المخزون', $response->json('message'));

        // التأكد من أن المخزون لم ينخفض بالسالب وظل 1
        $lowStockProduct->refresh();
        $this->assertEquals(1, $lowStockProduct->stock);

        // التأكد من عدم إنشاء أي طلب في قاعدة البيانات
        $this->assertDatabaseMissing('clinic_store_orders', [
            'patient_id' => $this->patientA->id,
            'customer_phone' => '01011111111',
        ]);
    }

    /**
     * 7. منع إتمام الطلب والسلة فارغة
     */
    public function test_empty_cart_checkout_rejected(): void
    {
        $response = $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/checkout', [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011111111',
                'delivery_address' => 'القاهرة - المعادي',
                'clinic_id' => $this->clinicA->id,
            ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('السلة فارغة', $response->json('message'));
    }

    /**
     * 8. رفض إتمام الطلب من مستخدم غير مسجل الدخول (Guest Checkout Blocked)
     */
    public function test_unauthenticated_checkout_rejected(): void
    {
        $response = $this->postJson('/mobile/store/checkout', [
            'customer_name' => 'زائر غير مسجل',
            'customer_phone' => '01011111111',
            'delivery_address' => 'القاهرة',
            'clinic_id' => $this->clinicA->id,
        ]);

        $response->assertStatus(401);
    }

    /**
     * 9. التحقق من صحة رقم الهاتف في إتمام الطلب
     */
    public function test_invalid_phone_number_fails_validation(): void
    {
        // إضافة منتج للسلة أولاً
        $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/cart/items', [
                'product_id' => $this->productA->id,
                'quantity' => 1,
                'clinic_id' => $this->clinicA->id,
            ]);

        $response = $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/checkout', [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '12345', // رقم غير صحيح
                'delivery_address' => 'القاهرة - المعادي',
                'clinic_id' => $this->clinicA->id,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['customer_phone']);
    }

    /**
     * 10. حظر الموظف الذي لا يمتلك صلاحية manage_store من الوصول لمتجر العيادة في لوحة التحكم
     */
    public function test_unauthorized_staff_without_store_permission_cannot_access_or_manage_store(): void
    {
        $staffRole = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'موظف استقبال',
            'slug' => 'receptionist',
            'is_default' => false,
        ]);

        $staff = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $staffRole->id,
            'name' => 'سارة الاستقبال',
            'phone' => '01099998888',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        // محاولة استعراض المنتجات في لوحة التحكم
        $responseProducts = $this->actingAs($staff, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get('/mobile/doctor-admin/store-products');
        $responseProducts->assertStatus(403);

        // محاولة استعراض طلبات المتجر
        $responseOrders = $this->actingAs($staff, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get('/mobile/doctor-admin/store-orders');
        $responseOrders->assertStatus(403);

        // محاولة إضافة منتج
        $responseStoreProd = $this->actingAs($staff, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson('/mobile/doctor-admin/store-products', [
                'name' => 'منتج غير مصرح',
                'category' => 'مستلزمات',
                'price' => 100,
                'stock' => 10,
            ]);
        $responseStoreProd->assertStatus(403);
    }

    /**
     * 11. السماح للموظف الحاصل على صلاحية manage_store بإدارة المتجر
     */
    public function test_authorized_staff_with_store_permission_can_access_store(): void
    {
        $staffRole = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مسؤول متجر',
            'slug' => 'store-manager',
            'is_default' => false,
        ]);

        $permManageStore = Permission::firstOrCreate([
            'key' => 'manage_store',
            'name' => 'إدارة متجر العيادة والطلبات',
            'is_active' => true,
        ]);

        $staffRole->permissions()->attach($permManageStore->id);

        $staff = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $staffRole->id,
            'name' => 'محمد مسؤول المخزن',
            'phone' => '01088887777',
            'password' => bcrypt('password123'),
            'staff_type' => 'nurse',
            'is_active' => true,
        ]);

        $responseProducts = $this->actingAs($staff, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get('/mobile/doctor-admin/store-products');
        $responseProducts->assertOk();

        $responseOrders = $this->actingAs($staff, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get('/mobile/doctor-admin/store-orders');
        $responseOrders->assertOk();
    }

    /**
     * 12. مكافحة الفبركة: عند عدم وجود طلبات بالعيادة يتم إرجاع مصفوفة فارغة بدون بيانات وهمية
     */
    public function test_zero_data_fabrication_empty_store_orders_returns_empty_array(): void
    {
        $response = $this->actingAs($this->doctorStaffB, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->get('/mobile/doctor-admin/store-orders');

        $response->assertOk();
        $response->assertDontSee('أم آدم');
        $response->assertDontSee('ORD-9482');
    }

    /**
     * 13. إلغاء المريض لطلبه في حالة pending مع استعادة المخزون تلقائياً
     */
    public function test_patient_can_cancel_pending_order_and_stock_is_restored(): void
    {
        // 1. المريض يشتري قطعتين من المنتج أ (المخزون الأساسي 5)
        $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/cart/items', [
                'product_id' => $this->productA->id,
                'quantity' => 2,
                'clinic_id' => $this->clinicA->id,
            ]);

        $checkoutResponse = $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/checkout', [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011111111',
                'delivery_address' => 'القاهرة - المعادي',
                'notes' => 'برجاء الاتصال قبل الوصول',
                'clinic_id' => $this->clinicA->id,
            ]);

        $checkoutResponse->assertOk();
        $orderNumber = $checkoutResponse->json('order.order_id') ?? $checkoutResponse->json('order.id');

        // التحقق من نقصان المخزون إلى 3
        $this->productA->refresh();
        $this->assertEquals(3, $this->productA->stock);

        // 2. المريض يقوم بإلغاء الطلب
        $cancelResponse = $this->actingAs($this->patientA, 'patient')
            ->postJson("/mobile/store/orders/{$orderNumber}/cancel", [
                'clinic_id' => $this->clinicA->id,
            ]);

        $cancelResponse->assertOk();
        $this->assertEquals('cancelled', $cancelResponse->json('order.status_key'));

        // 3. التحقق من استعادة المخزون إلى 5 في قاعدة البيانات
        $this->productA->refresh();
        $this->assertEquals(5, $this->productA->stock);
    }

    /**
     * 14. منع IDOR: المريض ب لا يمكنه إلغاء طلب يخص المريض أ
     */
    public function test_patient_cannot_cancel_another_patients_order(): void
    {
        $orderA = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-PATIENT-A-TEST',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011111111',
            'delivery_address' => 'القاهرة - المعادي',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        $orderA->items()->create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'unit_price' => 750.00,
            'quantity' => 1,
            'line_total' => 750.00,
        ]);

        // المريض ب يحاول إلغاء طلب المريض أ
        $response = $this->actingAs($this->patientB, 'patient')
            ->postJson("/mobile/store/orders/{$orderA->order_number}/cancel", [
                'clinic_id' => $this->clinicA->id,
            ]);

        $this->assertTrue(in_array($response->status(), [401, 403, 404], true));

        // التأكد من بقاء حالة الطلب pending وعدم تغييره
        $orderA->refresh();
        $this->assertEquals('pending', $orderA->status);
    }

    /**
     * 15. منع إلغاء الطلب إذا تجاوز حالة pending (مثلاً confirmed أو delivered)
     */
    public function test_patient_cannot_cancel_non_pending_order(): void
    {
        $order = StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-ALREADY-CONFIRMED',
            'customer_name' => 'أحمد مصطفى',
            'customer_phone' => '01011111111',
            'delivery_address' => 'القاهرة - المعادي',
            'subtotal' => 750.00,
            'shipping' => 0.00,
            'total' => 750.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'confirmed', // تم التأكيد من العيادة
        ]);

        $order->items()->create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'unit_price' => 750.00,
            'quantity' => 1,
            'line_total' => 750.00,
        ]);

        $response = $this->actingAs($this->patientA, 'patient')
            ->postJson("/mobile/store/orders/{$order->order_number}/cancel", [
                'clinic_id' => $this->clinicA->id,
            ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('لا يمكن إلغاء الطلب', $response->json('message'));
    }

    /**
     * 16. حفظ واستعراض ملاحظات التوصيل (Order Notes)
     */
    public function test_checkout_with_notes_persists_and_displays_in_tracking(): void
    {
        $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/cart/items', [
                'product_id' => $this->productA->id,
                'quantity' => 1,
                'clinic_id' => $this->clinicA->id,
            ]);

        $notesContent = 'العمارة رقم 4، الدور الثالث شقة 12، الاتصال قبل الحضور';

        $checkoutResponse = $this->actingAs($this->patientA, 'patient')
            ->postJson('/mobile/store/checkout', [
                'customer_name' => 'أحمد مصطفى',
                'customer_phone' => '01011111111',
                'delivery_address' => 'القاهرة - المعادي',
                'notes' => $notesContent,
                'clinic_id' => $this->clinicA->id,
            ]);

        $checkoutResponse->assertOk();
        $orderNumber = $checkoutResponse->json('order.order_id') ?? $checkoutResponse->json('order.id');

        $this->assertDatabaseHas('clinic_store_orders', [
            'order_number' => $orderNumber,
            'notes' => $notesContent,
        ]);

        $trackingResponse = $this->actingAs($this->patientA, 'patient')
            ->get("/mobile/store/order-tracking?order_id={$orderNumber}&clinic_id={$this->clinicA->id}");

        $trackingResponse->assertOk();
        $trackingResponse->assertSee($notesContent);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FamilyMembersScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', [
            '--path' => 'Modules/Patient/database/migrations/tenant/2026_10_29_000001_create_patient_dependents_table.php',
        ]);
        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000004_add_store_and_visit_fields.php',
        ]);
    }
    #[Test]
    public function family_members_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/family-members');

        $response->assertStatus(200);

        // Header assertions
        $response->assertSee('ملفات أفراد العائلة');
        $response->assertSee('إدارة وحجز ملفات التابعين والأبناء');

        // Summary Card assertions
        $response->assertSee('ملفات الرعاية العائلية');
        $response->assertSee('أفراد مسجلين');
        $response->assertSee('مواعيد قادمة');
        $response->assertSee('وصفات سارية');
        $response->assertSee('إضافة فرد');

        // Filter tabs assertions
        $response->assertSee('الكل (3)');
        $response->assertSee('البالغين (1)');
        $response->assertSee('الأبناء (2)');

        // Member 1 (Fatima) assertions
        $response->assertSee('فاطمة أحمد');
        $response->assertSee('الزوجة');
        $response->assertSee('#8473');
        $response->assertSee('39 سنة');
        $response->assertSee('بوبا للتأمين الطبي');
        $response->assertSee('كونكور 5 مجم (علاج منتظم)');
        $response->assertSee('لا توجد حساسية معروفة');

        // Member 2 (Youssef) assertions
        $response->assertSee('يوسف محمد عبد الله');
        $response->assertSee('الابن');
        $response->assertSee('#8474');
        $response->assertSee('12 سنة');
        $response->assertSee('O+');
        $response->assertSee('حساسية بنسلين (حرج)');
        $response->assertSee('تطعيمات المدارس محدثة');
        $response->assertSee('كشف أطفال وأنف وأذن');

        // Member 3 (Salma) assertions
        $response->assertSee('سلمى محمد عبد الله');
        $response->assertSee('الابنة');
        $response->assertSee('#8475');
        $response->assertSee('6 سنوات');
        $response->assertSee('الجرعة التنشيطية لمرحلة الروضة');

        // Action Buttons & Modal assertions
        $response->assertSee('حجز كشف للفرد');
        $response->assertSee('السجل الطبي');
        $response->assertSee('إضافة فرد جديد للملف العائلي');
        $response->assertSee('add-family-member-modal');
        $response->assertSee('حفظ وإضافة التابع');
    }

    #[Test]
    public function family_members_filter_category_attributes(): void
    {
        $response = $this->get('/mobile/profile/family-members');

        $response->assertStatus(200);
        $response->assertSee('data-category="adult"', false);
        $response->assertSee('data-category="child"', false);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="adult"', false);
        $response->assertSee('data-filter="child"', false);
    }
}

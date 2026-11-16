<?php

namespace Modules\Clinic\Database\Factories;

use Modules\Clinic\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

class PermissionFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\Permission::class;

    public function definition(): array
    {
        $permissions = [
            ['name' => 'إدارة المواعيد والحجوزات', 'desc' => 'تأكيد، إلغاء، وتعديل مواعيد الكشف.'],
            ['name' => 'عرض بيانات المرضى والملفات الطبية', 'desc' => 'الاطلاع على قائمة المرضى والسجل الطبي.'],
            ['name' => 'إدارة الفواتير والمدفوعات', 'desc' => 'تحصيل الرسوم وإصدار التقارير المالية.'],
            ['name' => 'إدارة الطاقم الطبي والموظفين', 'desc' => 'إضافة موظفين وتحديد الأدوار والصلاحيات.'],
            ['name' => 'تعديل جدول العمل والاستثناءات', 'desc' => 'ضبط مواعيد عمل الفروع والإجازات الطارئة.'],
            ['name' => 'الرد على المحادثات والشات', 'desc' => 'التواصل مع المرضى عبر الدردشة الفورية.'],
        ];

        $perm = fake()->randomElement($permissions);

        return [
            'key' => fake()->unique()->slug(2),
            'name' => $perm['name'],
            'description' => $perm['desc'],
            'is_active' => true,
        ];
    }
}

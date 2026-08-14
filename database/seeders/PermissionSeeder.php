<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            [
                'key' => 'manage_appointments',
                'name' => 'إدارة المواعيد والحجوزات',
                'description' => 'تأكيد، إلغاء، وتعديل مواعيد الكشف وحالة المريض.',
                'is_active' => true,
            ],
            [
                'key' => 'view_patients',
                'name' => 'عرض بيانات المرضى والملفات الطبية',
                'description' => 'الاطلاع على سجلات المرضى والبيانات الشخصية والروشتات.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_billing',
                'name' => 'إدارة الفواتير والمدفوعات',
                'description' => 'تحصيل المبالغ المالية وإصدار التقارير والإيصالات.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_staff',
                'name' => 'إدارة الطاقم الطبي والموظفين',
                'description' => 'إضافة موظفين جدد وضبط أدوارهم وصلاحياتهم.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_schedules',
                'name' => 'تعديل جدول العمل والاستثناءات',
                'description' => 'ضبط ساعات عمل العيادة والفروع والإجازات الرسمية.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_chat',
                'name' => 'الرد على محادثات المرضى',
                'description' => 'التواصل المباشر والإجابة عن استفسارات المرضى عبر الشات.',
                'is_active' => true,
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['key' => $permission['key']], $permission);
        }
    }
}

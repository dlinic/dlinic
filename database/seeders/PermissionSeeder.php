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
                'key' => 'view_patients',
                'name' => 'عرض بيانات المرضى',
                'description' => 'الاطلاع على بيانات التواصل وتاريخ حجوزات المرضى، من غير الملف الطبي.',
                'is_active' => true,
            ],
            [
                'key' => 'view_medical_records',
                'name' => 'عرض الملف الطبي للمرضى',
                'description' => 'فتح الملف الطبي والتعليمات الغذائية والتحاليل والروشتات الخاصة بالمرضى.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_patients',
                'name' => 'إدارة وتحديث بيانات المرضى',
                'description' => 'تحديث بيانات التواصل والملاحظات التشغيلية لمرضى العيادة.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_appointments',
                'name' => 'إدارة المواعيد والحجوزات',
                'description' => 'إنشاء وتعديل وتسكين مواعيد الكشف والاستشارات الطبيّة.',
                'is_active' => true,
            ],
            [
                'key' => 'confirm_appointments',
                'name' => 'تأكيد وتوثيق الحجوزات',
                'description' => 'الموافقة وتأكيد حضور المريض للموعد المحجوز.',
                'is_active' => true,
            ],
            [
                'key' => 'cancel_appointments',
                'name' => 'إلغاء واسترجاع المواعيد',
                'description' => 'إلغاء حجز المريض مع ذكر أسباب الإلغاء مع معالجة الاسترداد.',
                'is_active' => true,
            ],
            [
                'key' => 'check_in_patient',
                'name' => 'تسجيل وصول ودخول المريض (Check-in)',
                'description' => 'توثيق وصول المريض لمقر العيادة وتحويله لغرفة الكشف.',
                'is_active' => true,
            ],
            [
                'key' => 'view_own_schedule',
                'name' => 'عرض جدول ومواعيد الموظف الخاصة',
                'description' => 'رؤية الجدول الأسبوعي والشفتات الخاصة بالطبيب أو الممرض فقط.',
                'is_active' => true,
            ],
            [
                'key' => 'view_payments',
                'name' => 'عرض السجلات والتقارير المالية',
                'description' => 'الاطلاع على حركة التحصيل والملخصات المالية للعيادة.',
                'is_active' => true,
                'feature_key' => 'online-payments',
            ],
            [
                'key' => 'manage_billing',
                'name' => 'إدارة الفواتير والمدفوعات',
                'description' => 'تحصيل المبالغ النقدية وإصدار الفواتير وإيصالات الاستلام.',
                'is_active' => true,
                'feature_key' => 'online-payments',
            ],
            [
                'key' => 'manage_chat',
                'name' => 'الرد والتواصل عبر محادثات المرضى',
                'description' => 'التواصل المباشر والإجابة عن استفسارات المرضى عبر الشات.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_notifications',
                'name' => 'إرسال الإشعارات الجماعية للمرضى',
                'description' => 'إرسال تنبيهات جماعية موثوقة إلى مرضى العيادة.',
                'is_active' => true,
            ],
            [
                'key' => 'join_video_calls',
                'name' => 'الانضمام للمكالمات والاستشارات المرئية',
                'description' => 'حضور وإجراء جلسات الكشف الطبي عن بُعد عبر الفيديو.',
                'is_active' => true,
                'feature_key' => 'video-consultations',
            ],
            [
                'key' => 'manage_branch_schedule',
                'name' => 'إدارة مواعيد عمل الفروع والإجازات',
                'description' => 'تحديد مواعيد العمل الرسمية بالفروع والعطلات الطارئة.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_staff',
                'name' => 'إدارة الموظفين والأدوار',
                'description' => 'إضافة طاقم العمل بالعيادة وإنشاء الأدوار وتوزيع الصلاحيات عليهم.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_media',
                'name' => 'إدارة وسائط وفيديوهات العيادة',
                'description' => 'رفع وإدارة الفيديوهات والقصص التعريفية القصيرة الخاصة بالعيادة.',
                'is_active' => true,
                'feature_key' => 'clinic-stories-video',
            ],
            [
                'key' => 'manage_clinic_settings',
                'name' => 'إدارة وتعديل الملف الشخصي للعيادة',
                'description' => 'تعديل بيانات العيادة الأساسية والهوية البصرية والألوان والشعار.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_services',
                'name' => 'إدارة الخدمات والأسعار',
                'description' => 'إضافة وتعديل وحذف وتفعيل خدمات العيادة وأسعارها.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_coupons',
                'name' => 'إدارة كوبونات الخصم',
                'description' => 'إنشاء وتعديل وإيقاف وحذف كوبونات الخصم الخاصة بالعيادة.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_terms_and_policies',
                'name' => 'إدارة الشروط والأحكام وسياسة الخصوصية',
                'description' => 'تعديل وصياغة بنود الشروط والأحكام وسياسة الخصوصية بالعيادة.',
                'is_active' => true,
            ],
            [
                'key' => 'view_analytics',
                'name' => 'عرض تقارير وتحليلات العيادة',
                'description' => 'الاطلاع على إحصاءات الأداء والتقارير التحليلية الخاصة بالعيادة.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_reports',
                'name' => 'إدارة التقارير والإحصاءات',
                'description' => 'إنشاء وتصدير وإدارة التقارير الإحصائية الشاملة للعيادة.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_prescriptions',
                'name' => 'إصدار وإدارة الروشتات الطبية',
                'description' => 'إنشاء ومراجعة وإدارة الروشتات الطبية وطلبات إعادة صرف الأدوية.',
                'is_active' => true,
            ],
            [
                'key' => 'prescribe_medications',
                'name' => 'وصف الأدوية والعلاجات الطبية',
                'description' => 'صلاحية وصف الأدوية وإصدار التوصيات الدوائية للمرضى.',
                'is_active' => true,
            ],
            [
                'key' => 'manage_subscriptions',
                'name' => 'إدارة باقة العيادة والاشتراكات',
                'description' => 'عرض باقة العيادة الحالية وتجديد الاشتراك أو الترقية وإضافة ميزات مدفوعة.',
                'is_active' => true,
            ],
        ];

        $central = config('tenancy.central_connection', 'central');
        $featuresMap = \App\Models\Feature::on($central)->pluck('id', 'key')->toArray();

        foreach ($permissions as $permData) {
            $featureId = isset($permData['feature_key']) ? ($featuresMap[$permData['feature_key']] ?? null) : null;

            Permission::on($central)->updateOrCreate(
                ['key' => $permData['key']],
                [
                    'name' => $permData['name'],
                    'description' => $permData['description'],
                    'is_active' => $permData['is_active'],
                    'feature_id' => $featureId,
                ]
            );
        }
    }
}

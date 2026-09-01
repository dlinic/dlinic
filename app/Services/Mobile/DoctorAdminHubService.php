<?php

namespace App\Services\Mobile;

class DoctorAdminHubService
{
    public function getDashboardData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'clinic_status' => 'العيادة مفتوحة وتستقبل الكشوفات',
            'kpis' => [
                ['label' => 'كشوفات اليوم', 'value' => '18', 'unit' => 'كشف', 'icon' => 'medical_services', 'trend' => '+12%'],
                ['label' => 'إجمالي الإيراد', 'value' => '7,450', 'unit' => 'ج.م', 'icon' => 'payments', 'trend' => '+18%'],
                ['label' => 'الطابور الحالي', 'value' => '3', 'unit' => 'بالانتظار', 'icon' => 'hourglass_top', 'trend' => 'منتظم'],
                ['label' => 'طلبات المتجر', 'value' => '5', 'unit' => 'طلب جديد', 'icon' => 'shopping_bag', 'trend' => '+2'],
            ],
            'quick_actions' => [
                ['label' => 'روشتة ذكية جديدة', 'url' => '/mobile/doctor-admin/rx-builder', 'icon' => 'medication', 'color' => 'bg-clinic-primary text-white'],
                ['label' => 'نداء الدور التالي', 'url' => '/mobile/booking/queue-tracker', 'icon' => 'notifications_active', 'color' => 'bg-emerald-600 text-white'],
                ['label' => 'إرسال إشعار للمرضى', 'url' => '/mobile/doctor-admin/broadcast', 'icon' => 'campaign', 'color' => 'bg-amber-600 text-white'],
                ['label' => 'تقرير الإيرادات', 'url' => '/mobile/doctor-admin/finance', 'icon' => 'analytics', 'color' => 'bg-indigo-600 text-white'],
            ],
        ];
    }

    public function getStaffData(): array
    {
        return [
            'staff' => [
                ['name' => 'أ/ سارة محمود', 'role' => 'سكرتيرة الاستقبال والمواعيد', 'phone' => '01011122233', 'status' => 'نشط الآن', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=100&auto=format&fit=crop&q=80'],
                ['name' => 'د/ هاني فوزي', 'role' => 'طبيب مقيم ومساعد جراحة', 'phone' => '01122233344', 'status' => 'نشط الآن', 'avatar' => 'https://images.unsplash.com/photo-1537368910025-700350fe46c7?w=100&auto=format&fit=crop&q=80'],
                ['name' => 'أ/ مروة يوسف', 'role' => 'تمريض العيادة ورسم القلب', 'phone' => '01233344455', 'status' => 'إجازة اليوم', 'avatar' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=100&auto=format&fit=crop&q=80'],
            ],
        ];
    }

    public function getRxBuilderData(): array
    {
        return [
            'patient_name' => 'محمد صابر إبراهيم',
            'patient_age' => '45 سنة',
            'diagnosis_suggestions' => ['ارتفاع ضغط الدم الشرياني (Hypertension)', 'قصور بسيط بالشريان التاجي', 'اضطراب دهون الدم (Dyslipidemia)'],
            'popular_medicines' => [
                ['name' => 'Concor 5mg', 'dose' => 'قرص واحد يومياً صباحاً', 'type' => 'حبوب'],
                ['name' => 'Lipitor 20mg', 'dose' => 'قرص واحد يومياً مساءً قبل النوم', 'type' => 'حبوب'],
                ['name' => 'Aspocid 75mg', 'dose' => 'قرص للمضغ بعد الغداء', 'type' => 'مضغ'],
            ],
        ];
    }

    public function getBrandingData(): array
    {
        return [
            'clinic_name' => 'عيادة د. أحمد خليل لأمراض القلب والقسطرة',
            'tagline' => 'رعاية قلبية تخصصية متكاملة بأحدث المعايير الدولية',
            'primary_color' => '#0d9488',
            'branches_count' => 2,
        ];
    }

    public function getFeaturesToggleData(): array
    {
        return [
            'features' => [
                ['key' => 'telehealth', 'title' => 'الاستشارات المرئية عن بُعد (Telehealth)', 'desc' => 'تفعيل استقبال مكالمات الفيديو وحجز الكشوفات الأونلاين', 'enabled' => true],
                ['key' => 'store', 'title' => 'متجر المستلزمات والأجهزة الطبية', 'desc' => 'عرض وبيع الأجهزة والمكملات الطبية المعتمدة', 'enabled' => true],
                ['key' => 'home_visit', 'title' => 'طلب الكشف والزيارات المنزلية', 'desc' => 'إتاحة حجز الكشف المنزلي مع الطبيب والتمريض', 'enabled' => true],
                ['key' => 'smart_queue', 'title' => 'شاشة الطابور اللحظي الذكي', 'desc' => 'إظهار ترتيب المريض التقديري في غرفة الانتظار', 'enabled' => true],
            ],
        ];
    }

    public function getSchedulesData(): array
    {
        return [
            'branches' => [
                [
                    'branch' => 'فرع المعادي الرئيسي',
                    'days' => 'السبت، الإثنين، الأربعاء (04:00 م - 09:00 م)',
                    'slots_per_day' => 15,
                ],
                [
                    'branch' => 'فرع التجمع الخامس',
                    'days' => 'الأحد، الثلاثاء، الخميس (05:00 م - 10:00 م)',
                    'slots_per_day' => 12,
                ],
            ],
        ];
    }

    public function getServicesPricingData(): array
    {
        return [
            'services' => [
                ['name' => 'كشف استشاري قلب وقسطرة', 'price' => '450 ج.م', 'duration' => '30 دقيقة'],
                ['name' => 'رسم قلب رقمي مجهد (Stress ECG)', 'price' => '350 ج.م', 'duration' => '20 دقيقة'],
                ['name' => 'موجات صوتية على القلب (إيكو - Echo)', 'price' => '600 ج.م', 'duration' => '25 دقيقة'],
                ['name' => 'استشارة وزيارة منزلية خاصة', 'price' => '1,200 ج.م', 'duration' => '60 دقيقة'],
            ],
        ];
    }

    public function getMedicinesBankData(): array
    {
        return [
            'total_medicines' => 142,
            'medicines' => [
                ['name' => 'Concor (Bisoprolol)', 'category' => 'أدوية الضغط والنبض', 'forms' => '2.5mg, 5mg, 10mg'],
                ['name' => 'Lipitor (Atorvastatin)', 'category' => 'مخفضات الكوليسترول والدهون', 'forms' => '10mg, 20mg, 40mg'],
                ['name' => 'Plavix (Clopidogrel)', 'category' => 'مضادات التجلط وصفائح الدم', 'forms' => '75mg'],
                ['name' => 'Natrilix SR (Indapamide)', 'category' => 'مدرات البول والضغط', 'forms' => '1.5mg'],
            ],
        ];
    }

    public function getStoriesUploadData(): array
    {
        return [
            'published_stories' => [
                ['title' => 'نصائح لمرضى الضغط في فصل الصيف', 'views' => '4.8K', 'date' => '25 أغسطس 2026'],
                ['title' => 'كيفية التعامل مع خفقان القلب المفاجئ', 'views' => '9.3K', 'date' => '18 أغسطس 2026'],
            ],
        ];
    }

    public function getFinanceData(): array
    {
        return [
            'monthly_revenue' => '148,500 ج.م',
            'consultations_revenue' => '112,000 ج.م',
            'store_revenue' => '36,500 ج.م',
            'expenses' => '32,000 ج.م',
            'net_profit' => '116,500 ج.م',
        ];
    }

    public function getBroadcastData(): array
    {
        return [
            'audience_count' => '3,420 مريض نشط',
            'recent_broadcasts' => [
                ['title' => 'تنبيه: إجازة العيادة يوم الأحد القادم', 'sent_to' => 'جميع المرضى', 'date' => '28 أغسطس 2026'],
                ['title' => 'حملة قياس الضغط والكشف المبكر للقلب', 'sent_to' => 'مرضى الضغط المزمن', 'date' => '15 أغسطس 2026'],
            ],
        ];
    }

    public function getAuditLogsData(): array
    {
        return [
            'logs' => [
                ['user' => 'أ/ سارة محمود', 'action' => 'تأكيد حجز كشف للمريض محمد صابر', 'ip' => '192.168.1.104', 'time' => 'اليوم 04:15 م'],
                ['user' => 'د. أحمد خليل', 'action' => 'إصدار روشتة إلكترونية رقم RX-712', 'ip' => '192.168.1.101', 'time' => 'اليوم 03:40 م'],
                ['user' => 'النظام التلقائي', 'action' => 'تحديث حالة طابور الانتظار للرقم 12', 'ip' => '127.0.0.1', 'time' => 'اليوم 03:30 م'],
            ],
        ];
    }

    public function getCouponsData(): array
    {
        return [
            'coupons' => [
                ['code' => 'HEART2026', 'discount' => 'خصم 50 ج.م', 'used' => '84 مرة', 'status' => 'نشط'],
                ['code' => 'FAMILY20', 'discount' => 'خصم 20%', 'used' => '32 مرة', 'status' => 'نشط'],
            ],
        ];
    }

    public function getPrintableRxData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'doctor_title' => 'استشاري أمراض القلب والقسطرة التداخلية',
            'clinic_header' => 'مجمع عيادات النصر التخصصية',
            'clinic_phone' => '01012345678',
            'rx_code' => 'RX-2026-908',
            'patient_name' => 'محمد صابر إبراهيم',
            'date' => '01 سبتمبر 2026',
        ];
    }

    public function getStoreProductsAdminData(): array
    {
        return [
            'products_count' => 18,
            'products' => [
                ['name' => 'جهاز ضغط Omron M3 Comfort', 'stock' => 14, 'price' => '1,850 ج.م', 'sales' => 45],
                ['name' => 'أوميجا 3 نقي Triple Strength', 'stock' => 28, 'price' => '650 ج.م', 'sales' => 88],
                ['name' => 'جهاز سكر Accu-Chek Instant', 'stock' => 8, 'price' => '890 ج.م', 'sales' => 62],
            ],
        ];
    }

    public function getStoreOrdersAdminData(): array
    {
        return [
            'pending_orders' => 3,
            'orders' => [
                ['id' => 'ORD-9482', 'customer' => 'محمد صابر', 'items' => 'جهاز ضغط + أوميجا 3', 'total' => '2,450 ج.م', 'status' => 'خرج للشحن'],
                ['id' => 'ORD-9480', 'customer' => 'خالد عبد الرحمن', 'items' => 'جهاز سكر Accu-Chek', 'total' => '890 ج.م', 'status' => 'تم التجهيز'],
            ],
        ];
    }
}

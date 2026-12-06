<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LandingItem;
use App\Models\PlatformSetting;
use App\Services\LandingPageService;
use Illuminate\Database\Seeder;

class LandingPageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (LandingPageService::defaultSettings() as $key => $value) {
            PlatformSetting::firstOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        if (LandingItem::query()->exists()) {
            return;
        }

        $items = [
            // Stats
            [
                'section' => 'stat',
                'title_ar' => '+500',
                'title_en' => '500+',
                'subtitle_ar' => 'طبيب وعيادة متصلة',
                'subtitle_en' => 'Connected Clinics & Doctors',
                'icon' => 'local_hospital',
                'sort_order' => 1,
            ],
            [
                'section' => 'stat',
                'title_ar' => '+120K',
                'title_en' => '120K+',
                'subtitle_ar' => 'موعد وكشف ناجح',
                'subtitle_en' => 'Successful Appointments',
                'icon' => 'calendar_month',
                'sort_order' => 2,
            ],
            [
                'section' => 'stat',
                'title_ar' => '99.9%',
                'title_en' => '99.9%',
                'subtitle_ar' => 'جاهزية واستقرار المنصة',
                'subtitle_en' => 'Platform Uptime',
                'icon' => 'verified',
                'sort_order' => 3,
            ],
            [
                'section' => 'stat',
                'title_ar' => '24/7',
                'title_en' => '24/7',
                'subtitle_ar' => 'حجز ومتابعة لحظية',
                'subtitle_en' => 'Live Booking & Tracking',
                'icon' => 'schedule',
                'sort_order' => 4,
            ],

            // Patient Features
            [
                'section' => 'feature_patient',
                'title_ar' => 'حجز المواعيد في ثوانٍ',
                'title_en' => 'Instant Appointment Booking',
                'description_ar' => 'تصفح التخصصات والفروع المتاحة واختر الموعد المناسب لك مع تأكيد فوري.',
                'description_en' => 'Browse specialties and clinic branches and book your preferred slot with instant confirmation.',
                'icon' => 'event_available',
                'sort_order' => 1,
            ],
            [
                'section' => 'feature_patient',
                'title_ar' => 'تتبع الدور لحظياً (Queue Tracker)',
                'title_en' => 'Live Queue Tracker',
                'description_ar' => 'تابع رقم دورك والوقت المتوقع للدخول مباشرة من منزلك دون انتظار ممل.',
                'description_en' => 'Track your live queue position and estimated wait time from home without crowding.',
                'icon' => 'hourglass_top',
                'sort_order' => 2,
            ],
            [
                'section' => 'feature_patient',
                'title_ar' => 'استشارات فيديو ومحادثة آمنة',
                'title_en' => 'Video & Secure Chat',
                'description_ar' => 'تواصل صوتياً أو مرئياً مع طبيبك وشارك التقارير والتحاليل بأمان تام.',
                'description_en' => 'Consult your doctor via HD video or secure chat and share lab reports effortlessly.',
                'icon' => 'video_call',
                'sort_order' => 3,
            ],
            [
                'section' => 'feature_patient',
                'title_ar' => 'روشتاتك وتحاليلك في مكان واحد',
                'title_en' => 'Unified Prescriptions & Labs',
                'description_ar' => 'سجل طبي رقمي كامل يحفظ الوصفات الطبية، نتائج التحاليل، ومؤشرات الصحة.',
                'description_en' => 'A complete digital medical record keeping your prescriptions, lab results, and vitals.',
                'icon' => 'clinical_notes',
                'sort_order' => 4,
            ],
            [
                'section' => 'feature_patient',
                'title_ar' => 'متجر المستلزمات الطبية',
                'title_en' => 'Clinic Medical Store',
                'description_ar' => 'اطلب المكملات والمستلزمات الموصوفة من العيادة وتابع حالة شحنتك.',
                'description_en' => 'Order doctor-recommended supplies and supplements with live order tracking.',
                'icon' => 'local_pharmacy',
                'sort_order' => 5,
            ],
            [
                'section' => 'feature_patient',
                'title_ar' => 'إشعارات ذكية ودعم الوضع الليلي',
                'title_en' => 'Smart Alerts & Dark Mode',
                'description_ar' => 'تنبيهات بمواعيد الكشف وتحديثات الدور مع واجهة مريحة للعين ليلاً ونهاراً.',
                'description_en' => 'Timely appointment reminders and queue alerts with eye-friendly Light & Dark themes.',
                'icon' => 'dark_mode',
                'sort_order' => 6,
            ],

            // Doctor & Clinic Features
            [
                'section' => 'feature_doctor',
                'title_ar' => 'إدارة جدول العيادة والفروع',
                'title_en' => 'Multi-Branch Schedule Control',
                'description_ar' => 'نظّم مواعيد الأطباء، الإجازات، وسعة كل فرع بمرونة كاملة.',
                'description_en' => 'Manage doctor schedules, exceptions, and branch capacity from one place.',
                'icon' => 'edit_calendar',
                'sort_order' => 1,
            ],
            [
                'section' => 'feature_doctor',
                'title_ar' => 'سجل طبي إلكتروني (EMR)',
                'title_en' => 'Electronic Medical Records',
                'description_ar' => 'كتابة الروشتات، طلب التحاليل، ومراجعة التاريخ المرضي للمريض بضغطة زر.',
                'description_en' => 'Issue digital prescriptions, request lab reports, and review patient history in seconds.',
                'icon' => 'folder_shared',
                'sort_order' => 2,
            ],
            [
                'section' => 'feature_doctor',
                'title_ar' => 'إدارة الطاقم والصلاحيات',
                'title_en' => 'Staff & Role Permissions',
                'description_ar' => 'أضف المساعدين وطاقم التمريض والاستقبال بصلاحيات مخصصة لكل دور.',
                'description_en' => 'Add receptionists, nurses, and assistants with granular role-based access control.',
                'icon' => 'groups',
                'sort_order' => 3,
            ],
            [
                'section' => 'feature_doctor',
                'title_ar' => 'بوابات الدفع والتقارير المالية',
                'title_en' => 'Online Payments & Analytics',
                'description_ar' => 'اقبل المدفوعات الإلكترونية وتابع الإيرادات والفواتير والكوبونات لحظياً.',
                'description_en' => 'Accept online payments and monitor clinic revenue, invoices, and coupons in real time.',
                'icon' => 'payments',
                'sort_order' => 4,
            ],
            [
                'section' => 'feature_doctor',
                'title_ar' => 'تطبيق خاص لعيادتك (White-Label)',
                'title_en' => 'Dedicated White-Label App',
                'description_ar' => 'احصل على تطبيق باسم وشعار عيادتك على Google Play وApp Store.',
                'description_en' => 'Launch a branded mobile app with your clinic name and colors on Google Play & App Store.',
                'icon' => 'smartphone',
                'sort_order' => 5,
            ],
            [
                'section' => 'feature_doctor',
                'title_ar' => 'دخول سريع عبر رمز QR',
                'title_en' => 'Instant Clinic QR Onboarding',
                'description_ar' => 'اربط مرضاك بعيادتك فوراً عبر مسح رمز QR الخاص بالعيادة داخل التطبيق.',
                'description_en' => 'Onboard patients to your clinic instantly by scanning your unique clinic QR code.',
                'icon' => 'qr_code_scanner',
                'sort_order' => 6,
            ],

            // App Screenshots (Light + Dark pairs)
            [
                'section' => 'screenshot',
                'title_ar' => 'شاشة الترحيب الذكية',
                'title_en' => 'Smart Onboarding Screen',
                'description_ar' => 'بداية سريعة تعرّف المريض بمزايا العيادة والوصول الفوري للخدمات.',
                'description_en' => 'Welcoming onboarding experience highlighting clinic services and instant access.',
                'image_path' => 'images/landing/screenshots/onboarding-light.png',
                'image_path_dark' => 'images/landing/screenshots/onboarding-dark.png',
                'sort_order' => 1,
            ],
            [
                'section' => 'screenshot',
                'title_ar' => 'بوابة اختيار العيادة والطبيب',
                'title_en' => 'Doctor & Clinic Gateway',
                'description_ar' => 'تصفح الأطباء المتاحين أو اختر عيادتك بسهولة مع بحث سريع.',
                'description_en' => 'Browse available doctors or switch between your connected clinics seamlessly.',
                'image_path' => 'images/landing/screenshots/choose-doctor-light.png',
                'image_path_dark' => 'images/landing/screenshots/choose-doctor-dark.png',
                'sort_order' => 2,
            ],
            [
                'section' => 'screenshot',
                'title_ar' => 'بوابة الدخول الموحدة',
                'title_en' => 'Unified Auth Gateway',
                'description_ar' => 'تسجيل دخول آمن وسريع للمريض أو الطبيب مع دعم رمز التحقق OTP.',
                'description_en' => 'Fast and secure sign-in for both patients and doctors with OTP support.',
                'image_path' => 'images/landing/screenshots/auth-welcome-light.png',
                'image_path_dark' => 'images/landing/screenshots/auth-welcome-dark.png',
                'sort_order' => 3,
            ],
            [
                'section' => 'screenshot',
                'title_ar' => 'شاشة تسجيل الدخول',
                'title_en' => 'Modern Login Experience',
                'description_ar' => 'تصميم واضح ومتجاوب يدعم الوضعين النهاري والليلي بسلاسة.',
                'description_en' => 'Clean responsive login UI supporting both Light and Dark themes.',
                'image_path' => 'images/landing/screenshots/login-light.png',
                'image_path_dark' => 'images/landing/screenshots/login-dark.png',
                'sort_order' => 4,
            ],

            // Steps
            [
                'section' => 'step',
                'title_ar' => 'حمّل تطبيق دلينيك',
                'title_en' => 'Download Dlinic App',
                'description_ar' => 'نزّل التطبيق مجاناً من Google Play أو App Store على هاتفك في ثوانٍ.',
                'description_en' => 'Get Dlinic free from Google Play or the App Store in seconds.',
                'icon' => 'download',
                'sort_order' => 1,
            ],
            [
                'section' => 'step',
                'title_ar' => 'اختر العيادة أو امسح QR',
                'title_en' => 'Pick a Clinic or Scan QR',
                'description_ar' => 'ابحث عن طبيبك أو امسح رمز QR الخاص بعيادتك للربط الفوري.',
                'description_en' => 'Find your doctor or scan your clinic QR code to connect instantly.',
                'icon' => 'qr_code_2',
                'sort_order' => 2,
            ],
            [
                'section' => 'step',
                'title_ar' => 'احجز وتابع كشفك لحظياً',
                'title_en' => 'Book & Track Live',
                'description_ar' => 'احجز موعدك، تابع دورك لحظياً، واحصل على روشتاتك وتحاليلك رقمياً.',
                'description_en' => 'Book your visit, track the live queue, and receive digital prescriptions.',
                'icon' => 'task_alt',
                'sort_order' => 3,
            ],

            // FAQ
            [
                'section' => 'faq',
                'title_ar' => 'هل تطبيق دلينيك مجاني للمرضى؟',
                'title_en' => 'Is Dlinic free for patients?',
                'description_ar' => 'نعم، تحميل التطبيق واستخدامه لحجز المواعيد ومتابعة الدور والروشتات مجاني تماماً للمرضى.',
                'description_en' => 'Yes! Downloading and using Dlinic to book visits, track queues, and view prescriptions is completely free for patients.',
                'sort_order' => 1,
            ],
            [
                'section' => 'faq',
                'title_ar' => 'كيف يمكنني إضافة عيادتي أو الحصول على تطبيق خاص؟',
                'title_en' => 'How can I register my clinic or get a White-Label app?',
                'description_ar' => 'يمكنك التواصل معنا عبر نموذج التواصل أدناه أو البريد الإلكتروني الرسمي، وسيقوم فريقنا بتفعيل عيادتك خلال 24 ساعة.',
                'description_en' => 'Reach out via the contact form below or our official email, and our team will onboard your clinic within 24 hours.',
                'sort_order' => 2,
            ],
            [
                'section' => 'faq',
                'title_ar' => 'هل يدعم التطبيق الاستشارات الأونلاين والدفع الإلكتروني؟',
                'title_en' => 'Does Dlinic support video consultations and online payments?',
                'description_ar' => 'نعم، يدعم دلينيك مكالمات الفيديو والصوت والمحادثة الآمنة مع بوابات دفع إلكترونية معتمدة.',
                'description_en' => 'Yes, Dlinic includes HD video/audio consultations, secure chat, and integrated online payment gateways.',
                'sort_order' => 3,
            ],
            [
                'section' => 'faq',
                'title_ar' => 'هل بيانات المرضى والملفات الطبية آمنة؟',
                'title_en' => 'Is patient medical data secure?',
                'description_ar' => 'نلتزم بأعلى معايير التشفير وعزل قواعد بيانات العيادات لضمان خصوصية وأمان كافة السجلات الطبية.',
                'description_en' => 'We enforce strict encryption and per-clinic database isolation to keep every medical record private and secure.',
                'sort_order' => 4,
            ],
        ];

        foreach ($items as $item) {
            LandingItem::create(array_merge([
                'is_active' => true,
            ], $item));
        }

        LandingPageService::forgetCache();
    }
}

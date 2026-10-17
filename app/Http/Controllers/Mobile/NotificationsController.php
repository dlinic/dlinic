<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    /**
     * Display the mobile notifications center.
     */
    public function index(Request $request): View
    {
        $notifications = [
            [
                'id' => 1,
                'type' => 'appointment',
                'title' => 'تذكير بموعد الكشف القادم',
                'body' => 'موعدك القادم مع أ.د. أحمد عبد الرحمن الشريف غداً في تمام الساعة 07:00 م بفرع مدينة نصر.',
                'time' => 'منذ 15 دقيقة',
                'unread' => true,
                'icon' => 'calendar_clock',
                'color' => 'primary',
                'action_url' => route('mobile.appointments'),
                'action_label' => 'عرض تفاصيل الحجز',
            ],
            [
                'id' => 2,
                'type' => 'prescription',
                'title' => 'روشتة طبية جديدة معتمدة',
                'body' => 'قام الطبيب بإصدار الروشتة الطبية الخاصة بمتابعة ضغط الدم، يمكنك مراجعة الجرعات ومواعيد الأدوية الآن.',
                'time' => 'منذ ساعتين',
                'unread' => true,
                'icon' => 'prescriptions',
                'color' => 'indigo',
                'action_url' => route('mobile.profile.prescriptions'),
                'action_label' => 'عرض الروشتة والأدوية',
            ],
            [
                'id' => 3,
                'type' => 'telehealth',
                'title' => 'رسالة جديدة من العيادة',
                'body' => 'أهلاً بك، تم تأكيد نتائج التحاليل الأخيرة وحالتك ممتازة ومستقرة، يمكنك التواصل عبر المحادثة لأي استفسار.',
                'time' => 'منذ 5 ساعات',
                'unread' => false,
                'icon' => 'forum',
                'color' => 'emerald',
                'action_url' => route('mobile.chat'),
                'action_label' => 'فتح المحادثة',
            ],
            [
                'id' => 4,
                'type' => 'store',
                'title' => 'تم تأكيد طلبك من متجر العيادة',
                'body' => 'تم تجهيز طلبك لجهاز قياس الضغط الرقمي وجارِ شحنه إلى عنوانك المسجل.',
                'time' => 'أمس',
                'unread' => false,
                'icon' => 'local_shipping',
                'color' => 'blue',
                'action_url' => route('mobile.store.orders-history'),
                'action_label' => 'تتبع الشحنة',
            ],
            [
                'id' => 5,
                'type' => 'vital',
                'title' => 'تذكير بقياس الضغط اليومي',
                'body' => 'حان موعد تسجيل قياس ضغط الدم والنبض في ملفك الصحي لمساعدة الطبيب على متابعة الخطة العلاجية بدقة.',
                'time' => 'منذ يومين',
                'unread' => false,
                'icon' => 'favorite',
                'color' => 'rose',
                'action_url' => route('mobile.profile.blood-pressure'),
                'action_label' => 'تسجيل القياس',
            ],
        ];

        $unreadCount = collect($notifications)->where('unread', true)->count();

        return view('mobile.notifications.index', compact('notifications', 'unreadCount'));
    }
}

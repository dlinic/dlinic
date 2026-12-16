@php
    $clinicModel = $currentClinic ?? $clinic ?? null;
    $staffUser = $currentStaff ?? auth('clinic_web')->user();
    $can = static fn (string $screen): bool => \App\Support\DoctorAdminAccess::canOpenWeb($screen);
    $hasFeature = static fn (string $key): bool => $clinicModel ? $clinicModel->hasFeature($key) : false;

    $staffRoleLabel = match ($staffUser?->staff_type) {
        'doctor' => __('طبيب العيادة'),
        'nurse' => __('تمريض'),
        'secretary' => __('استقبال / سكرتارية'),
        'accountant' => __('محاسبة'),
        'assistant_doctor' => __('طبيب مساعد'),
        default => $staffUser?->role?->name ?? __('طاقم العيادة'),
    };
@endphp
<div class="app-sidebar__overlay" data-toggle="sidebar"></div>

<aside class="app-sidebar">
    <div class="app-sidebar__user">
        <div class="app-sidebar__user-avatar">
            <span>{{ mb_substr($staffUser?->name ?? 'D', 0, 1) }}</span>
            <span class="user-status-dot"></span>
        </div>
        <div class="app-sidebar__user-info">
            <p class="app-sidebar__user-name" title="{{ $staffUser?->name }}">{{ $staffUser?->name }}</p>
            <p class="app-sidebar__user-email" dir="ltr">{{ $staffUser?->phone ?: $staffUser?->email }}</p>
            <span class="badge badge-light text-primary mt-1 app-sidebar__role-badge">{{ $staffRoleLabel }}</span>
        </div>
    </div>

    <ul class="app-menu">
        {{-- 1. الرئيسية والتشغيل اليومي --}}
        <li class="app-menu__section"><span>{{ __('الرئيسية والتشغيل اليومي') }}</span></li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('clinic.dashboard') ? 'active' : '' }}" href="{{ route('clinic.dashboard') }}">
                <span class="material-symbols-outlined app-menu__icon">grid_view</span>
                <span class="app-menu__label">{{ __('لوحة التحكم') }}</span>
            </a>
        </li>
        @if($can('queue-manager') && $hasFeature('smart-queue'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.queue-manager') ? 'active' : '' }}" href="{{ route('clinic.queue-manager') }}">
                    <span class="material-symbols-outlined app-menu__icon">format_list_numbered</span>
                    <span class="app-menu__label">{{ __('إدارة الطابور الذكي') }}</span>
                </a>
            </li>
        @endif
        @if($can('pending-approvals'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.pending-approvals') ? 'active' : '' }}" href="{{ route('clinic.pending-approvals') }}">
                    <span class="material-symbols-outlined app-menu__icon">pending_actions</span>
                    <span class="app-menu__label">{{ __('اعتمادات الحجوزات') }}</span>
                </a>
            </li>
        @endif
        @if($can('calendar'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.calendar') ? 'active' : '' }}" href="{{ route('clinic.calendar') }}">
                    <span class="material-symbols-outlined app-menu__icon">calendar_month</span>
                    <span class="app-menu__label">{{ __('التقويم والمواعيد') }}</span>
                </a>
            </li>
        @endif
        @if($can('schedules'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.schedules') ? 'active' : '' }}" href="{{ route('clinic.schedules') }}">
                    <span class="material-symbols-outlined app-menu__icon">schedule</span>
                    <span class="app-menu__label">{{ __('جداول العمل والفروع') }}</span>
                </a>
            </li>
        @endif
        @if($can('notifications'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.notifications') ? 'active' : '' }}" href="{{ route('clinic.notifications') }}">
                    <span class="material-symbols-outlined app-menu__icon">notifications</span>
                    <span class="app-menu__label">{{ __('الإشعارات') }}</span>
                </a>
            </li>
        @endif

        {{-- 2. المرضى والملف الطبي --}}
        @if($can('patients') || $can('lab-reports') || $can('prescriptions'))
            <li class="app-menu__section"><span>{{ __('المرضى والملف الطبي') }}</span></li>
        @endif
        @if($can('patients'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.patients*') ? 'active' : '' }}" href="{{ route('clinic.patients') }}">
                    <span class="material-symbols-outlined app-menu__icon">groups</span>
                    <span class="app-menu__label">{{ __('دليل المرضى') }}</span>
                </a>
            </li>
        @endif
        @if($can('lab-reports'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.lab-reports*') ? 'active' : '' }}" href="{{ route('clinic.lab-reports') }}">
                    <span class="material-symbols-outlined app-menu__icon">biotech</span>
                    <span class="app-menu__label">{{ __('التحاليل والأشعة') }}</span>
                </a>
            </li>
        @endif
        @if($can('prescriptions'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.prescriptions*') ? 'active' : '' }}" href="{{ route('clinic.prescriptions') }}">
                    <span class="material-symbols-outlined app-menu__icon">prescriptions</span>
                    <span class="app-menu__label">{{ __('الروشتات الإلكترونية') }}</span>
                </a>
            </li>
        @endif

        {{-- 3. التواصل والاستشارات --}}
        @if(($can('chat-inbox') && $hasFeature('medical-chat')) || ($can('video-calls') && $hasFeature('video-consultations')) || $can('qa-management'))
            <li class="app-menu__section"><span>{{ __('التواصل والاستشارات') }}</span></li>
        @endif
        @if($can('chat-inbox') && $hasFeature('medical-chat'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.chat-inbox') ? 'active' : '' }}" href="{{ route('clinic.chat-inbox') }}">
                    <span class="material-symbols-outlined app-menu__icon">forum</span>
                    <span class="app-menu__label">{{ __('المحادثات الطبية') }}</span>
                </a>
            </li>
        @endif
        @if($can('video-calls') && $hasFeature('video-consultations'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.video-calls*', 'clinic.telehealth.*') ? 'active' : '' }}" href="{{ route('clinic.video-calls') }}">
                    <span class="material-symbols-outlined app-menu__icon">video_call</span>
                    <span class="app-menu__label">{{ __('مكالمات الفيديو') }}</span>
                </a>
            </li>
        @endif
        @if($can('qa-management'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.qa-management') ? 'active' : '' }}" href="{{ route('clinic.qa-management') }}">
                    <span class="material-symbols-outlined app-menu__icon">quiz</span>
                    <span class="app-menu__label">{{ __('بنك الأسئلة الطبية') }}</span>
                </a>
            </li>
        @endif

        {{-- 4. المحتوى والفيديوهات --}}
        @if($hasFeature('clinic-stories-video') && ($can('videos-upload') || $can('video-categories') || $can('stories')))
            <li class="app-menu__section"><span>{{ __('المحتوى والفيديوهات') }}</span></li>
            @if($can('videos-upload'))
                <li>
                    <a class="app-menu__item {{ request()->routeIs('clinic.videos-upload') ? 'active' : '' }}" href="{{ route('clinic.videos-upload') }}">
                        <span class="material-symbols-outlined app-menu__icon">video_library</span>
                        <span class="app-menu__label">{{ __('فيديوهات العيادة') }}</span>
                    </a>
                </li>
            @endif
            @if($can('video-categories'))
                <li>
                    <a class="app-menu__item {{ request()->routeIs('clinic.video-categories') ? 'active' : '' }}" href="{{ route('clinic.video-categories') }}">
                        <span class="material-symbols-outlined app-menu__icon">category</span>
                        <span class="app-menu__label">{{ __('تصنيفات الفيديو') }}</span>
                    </a>
                </li>
            @endif
            @if($can('stories'))
                <li>
                    <a class="app-menu__item {{ request()->routeIs('clinic.stories') ? 'active' : '' }}" href="{{ route('clinic.stories') }}">
                        <span class="material-symbols-outlined app-menu__icon">amp_stories</span>
                        <span class="app-menu__label">{{ __('الستوريز (24 ساعة)') }}</span>
                    </a>
                </li>
            @endif
        @endif

        {{-- 5. المالية والخدمات والتسويق --}}
        @if($can('payments') || $can('revenue-report') || $can('analytics') || $can('payment-methods') || $can('services-pricing') || $can('service-categories') || $can('coupons'))
            <li class="app-menu__section"><span>{{ __('المالية والخدمات والتسويق') }}</span></li>
        @endif
        @if($can('payments'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.payments*') ? 'active' : '' }}" href="{{ route('clinic.payments') }}">
                    <span class="material-symbols-outlined app-menu__icon">payments</span>
                    <span class="app-menu__label">{{ __('سجل المدفوعات') }}</span>
                </a>
            </li>
        @endif
        @if($can('revenue-report'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.revenue-report', 'clinic.finance') ? 'active' : '' }}" href="{{ route('clinic.revenue-report') }}">
                    <span class="material-symbols-outlined app-menu__icon">account_balance_wallet</span>
                    <span class="app-menu__label">{{ __('تقرير الإيرادات') }}</span>
                </a>
            </li>
        @endif
        @if($can('analytics'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.analytics') ? 'active' : '' }}" href="{{ route('clinic.analytics') }}">
                    <span class="material-symbols-outlined app-menu__icon">insights</span>
                    <span class="app-menu__label">{{ __('التحليلات والتقارير') }}</span>
                </a>
            </li>
        @endif
        @if($can('payment-methods'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.payment-methods') ? 'active' : '' }}" href="{{ route('clinic.payment-methods') }}">
                    <span class="material-symbols-outlined app-menu__icon">credit_card</span>
                    <span class="app-menu__label">{{ __('طرق الدفع') }}</span>
                </a>
            </li>
        @endif
        @if($can('services-pricing'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.services-pricing') ? 'active' : '' }}" href="{{ route('clinic.services-pricing') }}">
                    <span class="material-symbols-outlined app-menu__icon">medical_services</span>
                    <span class="app-menu__label">{{ __('الخدمات والأسعار') }}</span>
                </a>
            </li>
        @endif
        @if($can('service-categories'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.service-categories') ? 'active' : '' }}" href="{{ route('clinic.service-categories') }}">
                    <span class="material-symbols-outlined app-menu__icon">folder_copy</span>
                    <span class="app-menu__label">{{ __('تصنيفات الخدمات') }}</span>
                </a>
            </li>
        @endif
        @if($can('coupons'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.coupons') ? 'active' : '' }}" href="{{ route('clinic.coupons') }}">
                    <span class="material-symbols-outlined app-menu__icon">confirmation_number</span>
                    <span class="app-menu__label">{{ __('كوبونات الخصم') }}</span>
                </a>
            </li>
        @endif

        {{-- 6. الطاقم والإعدادات والسياسات --}}
        <li class="app-menu__section"><span>{{ __('الطاقم والإعدادات والسياسات') }}</span></li>
        @if($can('staff'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.staff') ? 'active' : '' }}" href="{{ route('clinic.staff') }}">
                    <span class="material-symbols-outlined app-menu__icon">badge</span>
                    <span class="app-menu__label">{{ __('طاقم العيادة') }}</span>
                </a>
            </li>
        @endif
        @if($can('roles'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.roles') ? 'active' : '' }}" href="{{ route('clinic.roles') }}">
                    <span class="material-symbols-outlined app-menu__icon">security</span>
                    <span class="app-menu__label">{{ __('الأدوار والصلاحيات') }}</span>
                </a>
            </li>
        @endif
        @if($can('settings'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.settings') ? 'active' : '' }}" href="{{ route('clinic.settings') }}">
                    <span class="material-symbols-outlined app-menu__icon">tune</span>
                    <span class="app-menu__label">{{ __('إعدادات الحجز والعيادة') }}</span>
                </a>
            </li>
        @endif
        @if($can('clinic-profile'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.clinic-profile') ? 'active' : '' }}" href="{{ route('clinic.clinic-profile') }}">
                    <span class="material-symbols-outlined app-menu__icon">local_hospital</span>
                    <span class="app-menu__label">{{ __('ملف العيادة') }}</span>
                </a>
            </li>
        @endif
        @if($can('branding'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.branding') ? 'active' : '' }}" href="{{ route('clinic.branding') }}">
                    <span class="material-symbols-outlined app-menu__icon">palette</span>
                    <span class="app-menu__label">{{ __('الهوية والألوان') }}</span>
                </a>
            </li>
        @endif
        @if($can('doctor-certificates'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.doctor-certificates') ? 'active' : '' }}" href="{{ route('clinic.doctor-certificates') }}">
                    <span class="material-symbols-outlined app-menu__icon">workspace_premium</span>
                    <span class="app-menu__label">{{ __('الشهادات والمؤهلات') }}</span>
                </a>
            </li>
        @endif
        @if($can('features-toggle'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.features-toggle') ? 'active' : '' }}" href="{{ route('clinic.features-toggle') }}">
                    <span class="material-symbols-outlined app-menu__icon">toggle_on</span>
                    <span class="app-menu__label">{{ __('إعدادات الميزات') }}</span>
                </a>
            </li>
        @endif
        @if($can('broadcast'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.broadcast') ? 'active' : '' }}" href="{{ route('clinic.broadcast') }}">
                    <span class="material-symbols-outlined app-menu__icon">campaign</span>
                    <span class="app-menu__label">{{ __('الإشعارات الجماعية') }}</span>
                </a>
            </li>
        @endif
        @if($can('subscription'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.subscription*') ? 'active' : '' }}" href="{{ route('clinic.subscription') }}">
                    <span class="material-symbols-outlined app-menu__icon">receipt_long</span>
                    <span class="app-menu__label">{{ __('الاشتراك والفواتير') }}</span>
                </a>
            </li>
        @endif
        @if($can('terms'))
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.terms') ? 'active' : '' }}" href="{{ route('clinic.terms') }}">
                    <span class="material-symbols-outlined app-menu__icon">gavel</span>
                    <span class="app-menu__label">{{ __('الشروط والأحكام') }}</span>
                </a>
            </li>
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.refund-policy') ? 'active' : '' }}" href="{{ route('clinic.refund-policy') }}">
                    <span class="material-symbols-outlined app-menu__icon">currency_exchange</span>
                    <span class="app-menu__label">{{ __('سياسة الاسترداد') }}</span>
                </a>
            </li>
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.privacy-policy') ? 'active' : '' }}" href="{{ route('clinic.privacy-policy') }}">
                    <span class="material-symbols-outlined app-menu__icon">privacy_tip</span>
                    <span class="app-menu__label">{{ __('سياسة الخصوصية') }}</span>
                </a>
            </li>
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.contact-us') ? 'active' : '' }}" href="{{ route('clinic.contact-us') }}">
                    <span class="material-symbols-outlined app-menu__icon">contact_support</span>
                    <span class="app-menu__label">{{ __('تواصل معنا') }}</span>
                </a>
            </li>
            <li>
                <a class="app-menu__item {{ request()->routeIs('clinic.about-us') ? 'active' : '' }}" href="{{ route('clinic.about-us') }}">
                    <span class="material-symbols-outlined app-menu__icon">info</span>
                    <span class="app-menu__label">{{ __('عن العيادة') }}</span>
                </a>
            </li>
        @endif
    </ul>
</aside>

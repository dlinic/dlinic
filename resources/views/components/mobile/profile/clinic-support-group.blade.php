@php
    $supportClinic = auth('patient')->user()?->clinic_id ? \App\Models\Clinic::find(auth('patient')->user()->clinic_id) : null;
    $supportChatEnabled = $supportClinic ? $supportClinic->hasFeature('medical-chat') : true;
@endphp
<div class="space-y-2 text-start">
    <div class="flex items-center justify-between px-1">
        <div class="flex items-center gap-2">
            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[15px]">help_center</span>
            </div>
            <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.support_title') }}</h3>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold">{{ __('mobile.profile.components.support_badge') }}</span>
    </div>

    <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs overflow-hidden divide-y divide-clinic-border/60">
        <a href="/mobile/doctor-profile" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-clinic-primary flex items-center justify-center shrink-0 border border-blue-500/20">
                    <span class="material-symbols-outlined text-[18px]">info</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.profile.components.about_clinic_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.profile.components.about_clinic_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        @if ($supportChatEnabled)
        <a href="/mobile/telehealth/chat" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-purple-500/20">
                    <span class="material-symbols-outlined text-[18px]">forum</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.profile.components.chat_support_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.profile.components.chat_support_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>
        @endif

        <a href="/mobile/telehealth/qa" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-slate-500/10 text-slate-600 dark:text-slate-400 flex items-center justify-center shrink-0 border border-slate-500/20">
                    <span class="material-symbols-outlined text-[18px]">quiz</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.profile.components.faq_support_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.profile.components.faq_support_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <a href="{{ route('mobile.contact-us') }}" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0 border border-sky-500/20">
                    <span class="material-symbols-outlined text-[18px]">contact_support</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.info.contact_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.info.contact_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <a href="{{ route('mobile.about-us') }}" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-500/20">
                    <span class="material-symbols-outlined text-[18px]">apartment</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.info.about_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.info.about_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <a href="{{ route('mobile.terms') }}" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[18px]">gavel</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.info.terms_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.info.terms_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <a href="{{ route('mobile.refund-policy') }}" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20">
                    <span class="material-symbols-outlined text-[18px]">currency_exchange</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.info.refund_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.info.refund_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <a href="{{ route('mobile.privacy-policy') }}" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 transition-colors group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[18px]">privacy_tip</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.info.privacy_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.info.privacy_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>
    </div>
</div>

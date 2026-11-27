@props([
    'patient' => []
])

<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5 relative overflow-hidden transition-all text-start">
    <div class="flex items-center gap-3.5">
        <div class="relative shrink-0">
            <div class="w-16 h-16 rounded-2xl overflow-hidden border-2 border-clinic-primary/25 shadow-xs bg-clinic-bg">
                <img src="{{ $patient['avatar_url'] ?? asset('images/default-avatar.svg') }}"
                     alt="{{ $patient['name'] ?? __('mobile.profile.components.patient_fallback') }}"
                     class="w-full h-full object-cover"/>
            </div>
            <a href="/mobile/profile/edit"
               id="edit-profile-avatar-btn"
               title="{{ __('mobile.profile.components.edit_profile_title') }}"
               class="absolute -bottom-1 -end-1 w-6 h-6 rounded-full bg-clinic-primary text-white flex items-center justify-center shadow-xs cursor-pointer active:scale-90 transition-transform">
                <span class="material-symbols-outlined text-[13px]">edit</span>
            </a>
        </div>

        <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-1.5 mb-0.5">
                <h2 class="text-sm font-black text-clinic-text truncate">{{ $patient['name'] ?? __('mobile.profile.components.patient_fallback') }}</h2>
                <span
                    class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 font-mono shrink-0">
                    {{ $patient['file_number'] ?? __('mobile.profile.not_available') }}
                </span>
            </div>
            @if (!empty($patient['phone']))<p class="text-[11px] text-clinic-muted font-mono font-medium line-clamp-1" dir="ltr">{{ $patient['phone'] }}</p>@endif

            <div
                class="inline-flex items-center gap-1.5 mt-1.5 px-2.5 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/60 text-[10px] font-bold text-clinic-text">
                @if (!empty($patient['blood_type']))<span class="text-rose-500 font-black inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[13px] text-rose-500 inline-block align-middle select-none">bloodtype</span>{{ $patient['blood_type'] }}</span>@endif
                <span class="text-clinic-border">•</span>
                <span>{{ $patient['age'] ?? __('mobile.profile.components.age_unrecorded') }}</span>
                <span class="text-clinic-border">•</span>
                @if (!empty($patient['weight']))<span>{{ $patient['weight'] }}</span>@endif
            </div>
        </div>
    </div>

    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between">
        <a href="/mobile/workspaces"
           class="w-full flex items-center justify-between p-2 rounded-xl bg-clinic-bg-subtle/70 hover:bg-clinic-primary-soft/40 active:scale-[0.99] border border-clinic-border/40 transition-all group cursor-pointer">
            <div class="flex items-center gap-2 min-w-0">
                <div
                    class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[14px]">hub</span>
                </div>
                <span class="text-[11px] font-bold text-clinic-text truncate">{{ __('mobile.profile.components.active_clinic_label', ['clinic' => $patient['active_doctor']['name'] ?? __('mobile.profile.components.undefined_clinic')]) }}</span>
            </div>
            <div class="flex items-center gap-1 shrink-0 text-clinic-primary text-[10px] font-black">
                <span>{{ __('mobile.profile.components.change_btn') }}</span>
                <span class="material-symbols-outlined text-[14px] ltr:rotate-180 group-hover:-translate-x-0.5 transition-transform">chevron_left</span>
            </div>
        </a>
    </div>
</div>

<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.referral_title', ['clinic' => $data['clinic_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
         x-data="{
            copied: false,
            code: '{{ $data['referral_code'] }}',
            link: '{{ $data['share_link'] }}',
            copyCode() {
                navigator.clipboard.writeText(this.code);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },
            copyLink() {
                navigator.clipboard.writeText(this.link);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
         }">
        <!-- 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            :title="__('mobile.profile.referral_header_title')" 
            :subtitle="__('mobile.profile.referral_header_subtitle')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-start">

            @if (session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="bg-gradient-to-br from-clinic-primary to-clinic-primary/80 rounded-3xl p-5 text-white shadow-md relative overflow-hidden space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-white/80 font-bold block">{{ __('mobile.profile.current_points_balance') }}</span>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="text-3xl font-black font-mono tracking-tight">{{ number_format($data['points']) }}</span>
                            <span class="text-xs font-bold text-white/90">{{ __('mobile.profile.point_unit') }}</span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center border border-white/30 shrink-0">
                        <span class="material-symbols-outlined text-[26px] text-amber-300">loyalty</span>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-white/20 text-xs">
                    <span class="text-white/80">{{ __('mobile.profile.equivalent_cash') }}</span>
                    <span class="font-black font-mono text-white text-sm bg-white/20 px-2.5 py-0.5 rounded-full backdrop-blur-xs">{{ $data['cash_value_formatted'] }}</span>
                </div>
            </div>

            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center border border-amber-500/20 shrink-0">
                        <span class="material-symbols-outlined text-[20px]">share</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.your_referral_code') }}</h3>
                        <span class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.referral_share_desc') }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-clinic-bg border border-dashed border-clinic-border flex items-center justify-between gap-3">
                    <span class="font-mono text-base font-black text-clinic-primary tracking-widest">{{ $data['referral_code'] }}</span>
                    <button type="button" 
                            @click="copyCode()" 
                            class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-[11px] font-bold flex items-center gap-1.5 transition-all shadow-2xs">
                        <span class="material-symbols-outlined text-[16px]" x-text="copied ? 'check' : 'content_copy'"></span>
                        <span x-text="copied ? @js(__('mobile.profile.copied')) : @js(__('mobile.profile.copy_code'))"></span>
                    </button>
                </div>

                <button type="button" 
                        @click="copyLink()" 
                        class="w-full h-11 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-black text-clinic-text hover:bg-clinic-border/40 transition-all flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">link</span>
                    <span>{{ __('mobile.profile.copy_direct_link') }}</span>
                </button>
            </div>

            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <h3 class="text-xs font-black text-clinic-text flex items-center gap-2">
                    <span class="material-symbols-outlined text-clinic-primary text-[18px]">lightbulb</span>
                    <span>{{ __('mobile.profile.how_program_works') }}</span>
                </h3>

                <div class="space-y-2.5">
                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60">
                        <div class="w-7 h-7 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0 font-bold text-xs mt-0.5">1</div>
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.profile.step_1_title') }}</span>
                            <p class="text-[10px] text-clinic-muted">{{ __('mobile.profile.step_1_desc', ['percent' => $data['settings']['patient_discount_percent'] ?? 15]) }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60">
                        <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0 font-bold text-xs mt-0.5">2</div>
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.profile.step_2_title') }}</span>
                            <p class="text-[10px] text-clinic-muted">{{ __('mobile.profile.step_2_desc', ['points' => $data['settings']['points_per_referral'] ?? 100]) }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60">
                        <div class="w-7 h-7 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0 font-bold text-xs mt-0.5">3</div>
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.profile.step_3_title') }}</span>
                            <p class="text-[10px] text-clinic-muted">{{ __('mobile.profile.step_3_desc', ['value' => $data['settings']['point_cash_value'] ?? 0.5]) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            @if (!empty($data['history']))
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <h3 class="text-xs font-black text-clinic-text flex items-center gap-2">
                        <span class="material-symbols-outlined text-clinic-primary text-[18px]">history</span>
                        <span>{{ __('mobile.profile.points_history') }}</span>
                    </h3>

                    <div class="space-y-2">
                        @foreach ($data['history'] as $item)
                            <div class="p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60 flex items-center justify-between text-xs">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-clinic-text block text-[11px]">{{ $item['note'] ?? __('mobile.profile.points_adjustment_default') }}</span>
                                    <span class="text-[9px] text-clinic-muted block">{{ $item['date'] ?? '' }}</span>
                                </div>
                                <span class="font-mono font-black {{ ($item['type'] ?? '') === 'bonus' ? 'text-emerald-500' : 'text-rose-500' }}">
                                    {{ ($item['type'] ?? '') === 'bonus' ? '+' : '-' }}{{ $item['points'] ?? 0 }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-mobile.layout>

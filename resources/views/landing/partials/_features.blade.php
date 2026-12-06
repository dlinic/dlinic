<section id="features" class="py-24" x-data="{ tab: 'patient' }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-14 space-y-3">
            <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold"
                  style="background-color: color-mix(in srgb, var(--lp-primary) 12%, transparent); color: var(--lp-primary);">
                {{ $isAr ? 'مميزات المنظومة' : 'Platform Capabilities' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black">{{ $txt('landing_features_title') }}</h2>
            <p class="lp-text-muted">{{ $txt('landing_features_subtitle') }}</p>

            {{-- Smooth Sliding Pill Switcher --}}
            <div class="relative inline-grid grid-cols-2 p-1.5 rounded-2xl lp-card mt-5 shadow-md min-w-[290px] sm:min-w-[340px]">
                <div class="absolute top-1.5 bottom-1.5 w-[calc(50%-6px)] rounded-xl lp-btn-primary shadow-sm transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                     :class="tab === 'patient'
                         ? '{{ $isAr ? 'right-1.5 translate-x-0' : 'left-1.5 translate-x-0' }}'
                         : '{{ $isAr ? 'right-1.5 -translate-x-full' : 'left-1.5 translate-x-full' }}'"></div>

                <button type="button" @click="tab = 'patient'"
                        :class="tab === 'patient' ? 'text-white' : 'lp-text-muted hover:text-[var(--lp-text)]'"
                        class="relative z-10 px-5 py-2.5 rounded-xl text-sm font-bold transition-colors duration-200 cursor-pointer flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">person</span>
                    <span>{{ $isAr ? 'للمريض' : 'For Patients' }}</span>
                </button>
                <button type="button" @click="tab = 'doctor'"
                        :class="tab === 'doctor' ? 'text-white' : 'lp-text-muted hover:text-[var(--lp-text)]'"
                        class="relative z-10 px-5 py-2.5 rounded-xl text-sm font-bold transition-colors duration-200 cursor-pointer flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">stethoscope</span>
                    <span>{{ $isAr ? 'للطبيب والعيادة' : 'For Doctors & Clinics' }}</span>
                </button>
            </div>
        </div>

        {{-- Patient Features Grid --}}
        <div x-show="tab === 'patient'"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($items['feature_patient'] as $idx => $feature)
                <div :class="tab === 'patient' ? 'lp-tab-card-in' : ''"
                     style="animation-delay: {{ $idx * 65 }}ms"
                     class="group lp-card lp-card-hover rounded-3xl p-7 hover:border-[var(--lp-primary)] shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between mb-5">
                        <div class="lp-icon-box w-12 h-12 rounded-2xl flex items-center justify-center"
                             style="background: linear-gradient(135deg, color-mix(in srgb, var(--lp-primary) 16%, transparent), color-mix(in srgb, var(--lp-accent) 12%, transparent)); color: var(--lp-primary);">
                            <span class="material-symbols-outlined text-[26px]">{{ $feature->icon ?: 'check_circle' }}</span>
                        </div>
                        <span class="text-xs font-black lp-text-muted opacity-40" dir="ltr">0{{ $idx + 1 }}</span>
                    </div>
                    <h3 class="text-lg font-extrabold mb-2">{{ $feature->localizedTitle($locale) }}</h3>
                    <p class="text-sm lp-text-muted leading-relaxed">{{ $feature->localizedDescription($locale) }}</p>
                </div>
            @endforeach
        </div>

        {{-- Doctor Features Grid --}}
        <div x-show="tab === 'doctor'" x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($items['feature_doctor'] as $idx => $feature)
                <div :class="tab === 'doctor' ? 'lp-tab-card-in' : ''"
                     style="animation-delay: {{ $idx * 65 }}ms"
                     class="group lp-card lp-card-hover rounded-3xl p-7 hover:border-[var(--lp-accent)] shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between mb-5">
                        <div class="lp-icon-box w-12 h-12 rounded-2xl flex items-center justify-center"
                             style="background: linear-gradient(135deg, color-mix(in srgb, var(--lp-accent) 18%, transparent), color-mix(in srgb, var(--lp-primary) 12%, transparent)); color: var(--lp-accent);">
                            <span class="material-symbols-outlined text-[26px]">{{ $feature->icon ?: 'medical_services' }}</span>
                        </div>
                        <span class="text-xs font-black lp-text-muted opacity-40" dir="ltr">0{{ $idx + 1 }}</span>
                    </div>
                    <h3 class="text-lg font-extrabold mb-2">{{ $feature->localizedTitle($locale) }}</h3>
                    <p class="text-sm lp-text-muted leading-relaxed">{{ $feature->localizedDescription($locale) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

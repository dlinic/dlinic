@props([
    'defaultName' => '',
    'defaultPhone' => '',
    'familyMembers' => [],
])

{{-- 
    ==============================================================================
    🌟 Patient Information Form Component (Mobile Booking)
    Signature inputs with Egyptian phone prefix, micro-focus states & privacy pill.
    ==============================================================================
--}}
<section class="space-y-3" id="step-patient-container">
    <x-mobile.section-title 
        :title="__('mobile.booking.patient_form.title')" 
        icon="person" 
    />

    <div class="bg-clinic-card border border-clinic-border rounded-3xl p-4 shadow-2xs space-y-4 relative overflow-hidden">
        @if (! empty($familyMembers))
            {{-- Who is this visit for: the account itself or a family member (in-clinic visits only) --}}
            <div class="space-y-1.5" id="booking-for-wrapper"
                 data-self-name="{{ $defaultName }}" data-self-phone="{{ $defaultPhone }}">
                <label class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">family_restroom</span>
                    <span>{{ __('الحجز لـ') }}</span>
                </label>
                <input type="hidden" id="booking-family-link-id" value="">
                <div class="flex flex-wrap gap-1.5" role="radiogroup">
                    <button type="button" role="radio" aria-checked="true" data-booking-for=""
                            class="booking-for-chip px-3 py-2 rounded-xl text-[11px] font-black border cursor-pointer transition-all bg-clinic-primary text-white border-clinic-primary">
                        {{ __('أنا') }}
                    </button>
                    @foreach ($familyMembers as $member)
                        <button type="button" role="radio" aria-checked="false"
                                data-booking-for="{{ $member['link_id'] }}"
                                data-name="{{ $member['name'] }}"
                                data-phone="{{ $member['phone'] ?? '' }}"
                                class="booking-for-chip px-3 py-2 rounded-xl text-[11px] font-bold border cursor-pointer transition-all bg-clinic-bg-subtle text-clinic-text border-clinic-border">
                            {{ \Illuminate\Support\Str::before($member['name'].' ', ' ') }}
                            <span class="text-clinic-muted font-bold">({{ $member['relationship_label'] }})</span>
                        </button>
                    @endforeach
                </div>
                <p class="hidden text-[10.5px] font-bold text-clinic-muted" id="booking-for-note">
                    {{ __('الحجز هيتسجل في ملف الفرد نفسه، والإشعارات والدفع هيوصلوك إنت.') }}
                </p>
                <p class="hidden text-[10.5px] font-bold text-amber-700 dark:text-amber-300" id="booking-for-online-note">
                    {{ __('الحجز لأفراد العائلة متاح للكشف في العيادة فقط حالياً.') }}
                </p>
            </div>
        @endif

        <!-- Patient Full Name -->
        <div class="space-y-1.5">
            <label for="booking-patient-name" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">badge</span>
                <span>{{ __('mobile.booking.patient_form.full_name_label') }} <span class="text-rose-500">*</span></span>
            </label>
            <input type="text" 
                   id="booking-patient-name" 
                   name="patient_name" 
                   value="{{ $defaultName }}"
                   placeholder="{{ __('mobile.booking.patient_form.full_name_placeholder') }}" 
                   class="w-full bg-clinic-bg-subtle border border-clinic-border focus:border-clinic-primary focus:bg-clinic-card focus:ring-2 focus:ring-clinic-primary/20 rounded-2xl px-4 py-3 text-xs font-bold text-clinic-text placeholder:text-clinic-subtle outline-none transition-all">
        </div>

        <!-- Patient Phone Number -->
        <div class="space-y-1.5">
            <label for="booking-patient-phone" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">phone_iphone</span>
                <span>{{ __('mobile.booking.patient_form.phone_label') }} <span class="text-rose-500">*</span></span>
            </label>
            <div class="relative flex items-center">
                <div class="absolute right-3.5 flex items-center gap-1.5 text-clinic-text text-xs font-black pointer-events-none border-l border-clinic-border pl-2.5">
                    <span class="inline-flex items-center justify-center shrink-0 w-5 h-3.5 rounded-xs overflow-hidden shadow-2xs border border-clinic-border/40">
                        <svg viewBox="0 0 24 16" class="w-full h-full block" aria-hidden="true">
                            <rect width="24" height="5.33" fill="#c8102e"/>
                            <rect y="5.33" width="24" height="5.34" fill="#ffffff"/>
                            <rect y="10.67" width="24" height="5.33" fill="#000000"/>
                            <ellipse cx="12" cy="8" rx="2" ry="1.6" fill="#c69214"/>
                        </svg>
                    </span>
                    <span dir="ltr" class="text-clinic-muted font-bold">+20</span>
                </div>
                <input type="tel" 
                       id="booking-patient-phone" 
                       name="patient_phone" 
                       value="{{ $defaultPhone }}"
                       placeholder="01012345678" 
                       dir="ltr"
                       class="w-full bg-clinic-bg-subtle border border-clinic-border focus:border-clinic-primary focus:bg-clinic-card focus:ring-2 focus:ring-clinic-primary/20 rounded-2xl pr-24 pl-4 py-3 text-xs font-black text-clinic-text placeholder:text-clinic-subtle outline-none transition-all text-left">
            </div>
            <span class="text-[10px] text-clinic-muted block font-medium">{{ __('mobile.booking.patient_form.whatsapp_note') }}</span>
        </div>

        <!-- Optional Visit Reason / Medical Notes -->
        <div class="space-y-1.5">
            <label for="booking-notes" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">clinical_notes</span>
                <span>{{ __('mobile.booking.patient_form.reason_label') }} <span class="text-clinic-muted font-normal text-[11px]">{{ __('mobile.booking.patient_form.optional') }}</span></span>
            </label>
            <textarea id="booking-notes" 
                      name="notes" 
                      rows="2" 
                      placeholder="{{ __('mobile.booking.patient_form.reason_placeholder') }}" 
                      class="w-full bg-clinic-bg-subtle border border-clinic-border focus:border-clinic-primary focus:bg-clinic-card focus:ring-2 focus:ring-clinic-primary/20 rounded-2xl p-3 text-xs font-medium text-clinic-text placeholder:text-clinic-subtle outline-none resize-none transition-all leading-relaxed"></textarea>
        </div>

        <!-- Privacy & Security Guarantee Banner -->
        <div class="pt-2 border-t border-clinic-border/60 flex items-center gap-2 text-[10px] text-clinic-muted">
            <span class="material-symbols-outlined text-[14px] text-emerald-500">lock</span>
            <span>{{ __('mobile.booking.patient_form.privacy_note') }}</span>
        </div>
    </div>
</section>

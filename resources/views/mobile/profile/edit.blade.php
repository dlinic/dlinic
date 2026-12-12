<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.edit_title', ['clinic' => $data['clinic_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            :title="__('mobile.profile.edit_header_title')" 
            :subtitle="__('mobile.profile.edit_header_subtitle')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 2. Scrollable Form Body -->
        <form action="{{ route('mobile.profile.update') }}" method="POST" class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-start">
            @csrf

            @if(session('success'))
                <div class="bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 rounded-2xl p-3 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            <div class="flex flex-col items-center justify-center pt-2 space-y-2">
                <div class="relative">
                    <div class="w-20 h-20 rounded-full overflow-hidden border-2 border-clinic-primary/30 p-0.5 bg-clinic-card shadow-xs">
                        <img src="{{ $data['avatar_url'] }}" alt="{{ $data['name'] }}" class="w-full h-full object-cover rounded-full" />
                    </div>
                    <button type="button" class="w-7 h-7 rounded-full bg-clinic-primary text-white flex items-center justify-center absolute bottom-0 end-0 border-2 border-clinic-card shadow-xs cursor-pointer active:scale-95 transition-transform">
                        <span class="material-symbols-outlined text-[14px]">photo_camera</span>
                    </button>
                </div>
                <span class="text-[10px] text-clinic-muted font-bold">{{ __('mobile.profile.change_photo') }}</span>
            </div>

            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h3 class="text-xs font-black text-clinic-text border-b border-clinic-border/60 pb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">person</span>
                    {{ __('mobile.profile.basic_info') }}
                </h3>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.full_name') }}</label>
                    <input type="text" name="name" required value="{{ $data['name'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary transition-colors" />
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.mobile_phone') }}</label>
                    <input type="tel" name="phone" required value="{{ $data['phone'] }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold font-mono focus:outline-none focus:border-clinic-primary transition-colors" />
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.email') }}</label>
                    <input type="email" name="email" value="{{ $data['email'] }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold font-mono focus:outline-none focus:border-clinic-primary transition-colors" />
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.home_address') }}</label>
                    <input type="text" name="address" value="{{ $data['address'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary transition-colors" />
                </div>
            </div>

            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h3 class="text-xs font-black text-clinic-text border-b border-clinic-border/60 pb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">medical_services</span>
                    {{ __('mobile.profile.clinical_info') }}
                </h3>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.blood_type') }}</label>
                        <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary transition-colors">
                            <option value="">{{ __('mobile.profile.not_recorded') }}</option>
                            @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bloodType)
                                <option value="{{ $bloodType }}" @selected(($data['blood_type'] ?? '') === $bloodType)>{{ $bloodType }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.birth_date') }}</label>
                        <input type="date" name="birth_date" value="{{ $data['birth_date'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text font-bold font-mono focus:outline-none focus:border-clinic-primary transition-colors" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.gender') }}</label>
                        <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary transition-colors">
                            <option value="">{{ __('mobile.profile.not_recorded') }}</option>
                            <option value="male" @selected(in_array($data['gender'] ?? '', ['male', 'ذكر'], true))>{{ __('mobile.profile.male') }}</option>
                            <option value="female" @selected(in_array($data['gender'] ?? '', ['female', 'أنثى'], true))>{{ __('mobile.profile.female') }}</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.national_id') }}</label>
                        @if (! empty($data['national_id_locked']))
                            {{-- Set once: it links the clinic files to this account, so it is not edited here. --}}
                            <div class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-muted font-bold font-mono" dir="ltr">{{ $data['national_id'] }}</div>
                            <p class="text-[10px] font-bold text-clinic-muted">{{ __('لتعديل الرقم القومي تواصل مع الدعم.') }}</p>
                        @else
                            <input type="text" name="national_id" inputmode="numeric" maxlength="14" value="{{ old('national_id') }}" placeholder="{{ __('14 رقماً كما في البطاقة') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold font-mono focus:outline-none focus:border-clinic-primary transition-colors" />
                            @error('national_id')<p class="text-[10.5px] font-bold text-rose-500">{{ $message }}</p>@enderror
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h3 class="text-xs font-black text-clinic-text border-b border-clinic-border/60 pb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px] text-rose-500">e911_emergency</span>
                    {{ __('mobile.profile.emergency_contact') }}
                </h3>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.companion_relation') }}</label>
                        <input type="text" name="emergency_contact_name" value="{{ $data['emergency_contact']['name'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary transition-colors" />
                    </div>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-muted block">{{ __('mobile.profile.emergency_phone') }}</label>
                        <input type="tel" name="emergency_contact_phone" value="{{ $data['emergency_contact']['phone'] }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold font-mono focus:outline-none focus:border-clinic-primary transition-colors" />
                    </div>
                </div>
            </div>

            <div class="pt-2 pb-6">
                <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs py-3.5 rounded-2xl shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>{{ __('mobile.profile.save_profile_btn') }}</span>
                </button>
            </div>
        </form>
    </div>
</x-mobile.layout>

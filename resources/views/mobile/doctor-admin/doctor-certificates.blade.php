<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('إدارة الشهادات والاعتمادات الطبية |') }} {{ $data['doctor']['name'] }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
         x-data="{ 
            activeTab: ['credentials', 'certificates', 'awards'].includes(sessionStorage.getItem('doctorCertificatesTab')) ? sessionStorage.getItem('doctorCertificatesTab') : 'credentials',
            showCertModal: false,
            showAwardModal: false 
         }"
         x-init="sessionStorage.removeItem('doctorCertificatesTab')"
         {{-- After adding or deleting, the page reloads: come back to the same tab --}}
         @submit="if (! $event.defaultPrevented) sessionStorage.setItem('doctorCertificatesTab', activeTab)">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.settings')" 
            :title="__('الشهادات والاعتمادات الطبية')" 
            :subtitle="__('إدارة المؤهلات الأكاديمية، سنوات الخبرة، والعضويات')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-32 text-start flex-1 overflow-y-auto hide-scrollbar">

            {{-- رسالة نجاح العملية --}}
            @if (session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1 shadow-2xs">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- 🌟 1. Doctor Hero Summary Card -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-3">
                        <img src="{{ $data['doctor']['avatar'] ?: asset('images/default-doctor.svg') }}" 
                             alt="{{ $data['doctor']['name'] }}" 
                             class="w-14 h-14 rounded-2xl object-cover border border-clinic-border shadow-2xs shrink-0">
                        <div class="space-y-0.5 min-w-0">
                            <h2 class="text-sm font-black text-clinic-text truncate">{{ $data['doctor']['name'] }}</h2>
                            <p class="text-[11px] text-clinic-muted font-bold truncate">{{ $data['doctor']['title'] }}</p>
                            <span class="inline-flex items-center gap-1 text-[9px] font-bold text-clinic-primary bg-clinic-primary/10 px-2 py-0.5 rounded-lg border border-clinic-primary/20">
                                {{ $data['doctor']['specialty'] }}
                            </span>
                        </div>
                    </div>

                    <a href="{{ route('mobile.booking.doctor-certificates') }}" target="_blank"
                       class="shrink-0 p-2 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border flex items-center gap-1 text-[10px] font-bold transition-colors">
                        <span class="material-symbols-outlined text-[16px]">visibility</span>
                        <span class="hidden sm:inline">{{ __('معاينة صفحة المريض') }}</span>
                    </a>
                </div>

                <!-- Stats summary -->
                <div class="grid grid-cols-3 gap-2 text-center pt-0.5">
                    <div class="bg-clinic-bg-subtle rounded-2xl p-2 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-bold block">{{ __('سنوات الخبرة') }}</span>
                    <strong class="text-xs font-black font-mono text-clinic-text">{{ $data['doctor']['experience_years'] !== null ? $data['doctor']['experience_years'].__(' سنة') : __('غير مسجل') }}</strong>
                    </div>
                    <div class="bg-clinic-bg-subtle rounded-2xl p-2 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-bold block">{{ __('الشهادات المسجلة') }}</span>
                        <strong class="text-xs font-black font-mono text-clinic-primary">{{ $data['stats']['certificates_count'] }}</strong>
                    </div>
                    <div class="bg-clinic-bg-subtle rounded-2xl p-2 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-bold block">{{ __('الجوائز والتكريمات') }}</span>
                        <strong class="text-xs font-black font-mono text-amber-600">{{ $data['stats']['awards_count'] }}</strong>
                    </div>
                </div>
            </div>

            <!-- 🔹 2. Navigation Tabs Bar -->
            <div class="flex items-center gap-1.5 p-1 bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs text-xs font-black">
                <button type="button" 
                        @click="activeTab = 'credentials'" 
                        :class="activeTab === 'credentials' ? 'bg-clinic-primary text-white shadow-xs' : 'text-clinic-muted hover:text-clinic-text'"
                        class="flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">badge</span>
                    <span>{{ __('الخبرة والعضويات') }}</span>
                </button>
                <button type="button" 
                        @click="activeTab = 'certificates'" 
                        :class="activeTab === 'certificates' ? 'bg-clinic-primary text-white shadow-xs' : 'text-clinic-muted hover:text-clinic-text'"
                        class="flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">school</span>
                    <span>{{ __('الشهادات (') }}{{ $data['stats']['certificates_count'] }})</span>
                </button>
                <button type="button" 
                        @click="activeTab = 'awards'" 
                        :class="activeTab === 'awards' ? 'bg-clinic-primary text-white shadow-xs' : 'text-clinic-muted hover:text-clinic-text'"
                        class="flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">military_tech</span>
                    <span>{{ __('الجوائز (') }}{{ $data['stats']['awards_count'] }})</span>
                </button>
            </div>

            <!-- ==================== TAB 1: البيانات المهنية والعضويات ==================== -->
            <div x-show="activeTab === 'credentials'" x-transition class="space-y-4">
                <form action="{{ route('mobile.doctor-admin.doctor-certificates.credentials') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                        <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                            <span class="material-symbols-outlined text-[20px] text-clinic-primary">workspace_premium</span>
                            <div>
                                <h3 class="text-xs font-black text-clinic-text">{{ __('الاعتمادات والمؤهلات المهنية الأساسية') }}</h3>
                                <p class="text-[10px] text-clinic-muted font-medium">{{ __('البيانات التي تظهر للمريض في بروفايل الطبيب وصفحة الحجز') }}</p>
                            </div>
                        </div>

                        {{-- اللقب الطبي وسنوات الخبرة --}}
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label for="doc-title-input" class="text-[10px] font-black text-clinic-muted block">{{ __('اللقب الطبي / الدرجة العلمية:') }}</label>
                                <input type="text" id="doc-title-input" name="title" 
                                       value="{{ old('title', $data['doctor']['title']) }}" 
                                       placeholder="{{ __('استشاري أول جراحة القلب') }}" 
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                                @if ($bilingualContentEnabled ?? false)
                                    <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                        <label for="doc-title-input-en" class="text-[10px] font-black text-clinic-muted block">
                                            {{ __('اللقب الطبي / الدرجة العلمية') }}
                                            <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                        </label>
                                        <input type="text" id="doc-title-input-en" name="title_en" value="{{ old('title_en', $data['doctor']['title_en'] ?? '') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1">
                                <label for="doc-exp-input" class="text-[10px] font-black text-clinic-muted block">{{ __('سنوات الخبرة السريرية:') }}</label>
                                <input type="number" id="doc-exp-input" name="experience_years" min="0" max="80" 
                                       value="{{ old('experience_years', $data['doctor']['experience_years']) }}" 
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center" />
                            </div>
                        </div>

                        {{-- التخصص الدقيق والشهادة البارزة --}}
                        <div class="space-y-2.5">
                            <div class="space-y-1">
                                <label for="doc-specialty-input" class="text-[10px] font-black text-clinic-muted block">{{ __('التخصص الدقيق:') }}</label>
                                <input type="text" id="doc-specialty-input" name="specialty" 
                                       value="{{ old('specialty', $data['doctor']['specialty']) }}" 
                                       placeholder="{{ __('أمراض القلب التداخلية والقسطرة') }}" 
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                                @if ($bilingualContentEnabled ?? false)
                                    <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                        <label for="doc-specialty-input-en" class="text-[10px] font-black text-clinic-muted block">
                                            {{ __('التخصص الدقيق') }}
                                            <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                        </label>
                                        <input type="text" id="doc-specialty-input-en" name="specialty_en" value="{{ old('specialty_en', $data['doctor']['specialty_en'] ?? '') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1">
                                <label for="doc-feat-input" class="text-[10px] font-black text-clinic-muted block">{{ __('الشهادة أو الزمالة البارزة (Highlight Credential):') }}</label>
                                <input type="text" id="doc-feat-input" name="featured_certificate" 
                                       value="{{ old('featured_certificate', $data['doctor']['featured_certificate']) }}" 
                                       placeholder="{{ __('الزمالة الملكية البريطانية لأمراض القلب (FRCP)') }}" 
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                                @if ($bilingualContentEnabled ?? false)
                                    <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                        <label for="doc-feat-input-en" class="text-[10px] font-black text-clinic-muted block">
                                            {{ __('الشهادة أو الزمالة البارزة') }}
                                            <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                        </label>
                                        <input type="text" id="doc-feat-input-en" name="featured_certificate_en" value="{{ old('featured_certificate_en', $data['doctor']['featured_certificate_en'] ?? '') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- العضويات والجمعيات المهنية --}}
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label for="doc-memberships-input" class="text-[10px] font-black text-clinic-muted block">{{ __('العضويات والزمالات المهنية والنقابية:') }}</label>
                                <span class="text-[9px] text-clinic-muted">{{ __('افصل بين العضويات بسطر جديد أو فاصلة') }}</span>
                            </div>
                            <textarea id="doc-memberships-input" name="memberships" rows="3" 
                                      placeholder="{{ __('عضو نقابة الأطباء المصرية&#10;عضو الجمعية الأوروبية لأمراض القلب (ESC)&#10;زميل الكلية الأمريكية لأمراض القلب (FACC)') }}"
                                      class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ old('memberships', $data['doctor']['memberships']) }}</textarea>
                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="doc-memberships-input-en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('العضويات والزمالات المهنية') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <textarea id="doc-memberships-input-en" name="memberships_en" rows="3" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ old('memberships_en', $data['doctor']['memberships_en'] ?? '') }}</textarea>
                                </div>
                            @endif
                        </div>

                        {{-- النبذة التعريفية والسيرة المهنية --}}
                        <div class="space-y-1">
                            <label for="doc-bio-input" class="text-[10px] font-black text-clinic-muted block">{{ __('النبذة التعريفية والسيرة المهنية (Bio):') }}</label>
                            <textarea id="doc-bio-input" name="bio" rows="3" 
                                      placeholder="{{ __('اكتب نبذة مختصرة عن مسيرتك الطبية وخبراتك السريرية...') }}"
                                      class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ old('bio', $data['doctor']['bio']) }}</textarea>
                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="doc-bio-input-en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('النبذة التعريفية والسيرة المهنية') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <textarea id="doc-bio-input-en" name="bio_en" rows="3" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ old('bio_en', $data['doctor']['bio_en'] ?? '') }}</textarea>
                                </div>
                            @endif
                        </div>

                        <div class="pt-2">
                            <button type="submit" 
                                    class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 px-4 rounded-xl shadow-xs transition-all flex items-center justify-center gap-2 active:scale-98 cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">save</span>
                                <span>{{ __('حفظ وتحديث بيانات الطبيب والاعتمادات') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ==================== TAB 2: الشهادات والمؤهلات الأكاديمية ==================== -->
            <div x-show="activeTab === 'certificates'" x-transition class="space-y-4">
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-clinic-primary">school</span>
                            <div>
                                <h3 class="text-xs font-black text-clinic-text">{{ __('الشهادات والمؤهلات الأكاديمية') }}</h3>
                                <p class="text-[10px] text-clinic-muted font-medium">{{ __('البكالوريوس، الماجستير، الدكتوراه، والزمالات الأكاديمية') }}</p>
                            </div>
                        </div>

                        <button type="button" @click="showCertModal = true"
                                class="px-3 py-1.5 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary text-xs font-black flex items-center gap-1 transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">add</span>
                            <span>{{ __('إضافة شهادة') }}</span>
                        </button>
                    </div>

                    {{-- قائمة الشهادات الحالية --}}
                    <div class="space-y-2.5">
                        @forelse ($data['certificates'] as $cert)
                            <div class="p-3.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 flex items-start justify-between gap-3 text-start">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20 flex items-center justify-center shrink-0 mt-0.5">
                                        <span class="material-symbols-outlined text-[18px]">school</span>
                                    </div>
                                    <div class="space-y-0.5 min-w-0">
                                        <h4 class="text-xs font-bold text-clinic-text leading-snug">{{ $cert->name }}</h4>
                                        <p class="text-[10px] text-clinic-muted">{{ $cert->institution }} • <span class="font-mono font-bold">{{ $cert->year }}</span></p>
                                    </div>
                                </div>

                                <form action="{{ route('mobile.doctor-admin.doctor-certificates.destroy', $cert->id) }}" method="POST" data-app-confirm="{{ __('هل أنت متأكد من رغبتك في حذف هذه الشهادة؟') }}" data-app-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-500/10 transition-colors cursor-pointer" title="{{ __('حذف الشهادة') }}">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="p-6 rounded-2xl bg-clinic-bg-subtle border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                                {{ __('لا توجد شهادات أكاديمية مسجلة حتى الآن. انقر على "إضافة شهادة" لإضافة أول مؤهل.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- ==================== TAB 3: الجوائز والتكريمات الطبية ==================== -->
            <div x-show="activeTab === 'awards'" x-transition class="space-y-4">
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-amber-500">military_tech</span>
                            <div>
                                <h3 class="text-xs font-black text-clinic-text">{{ __('الجوائز والتكريمات الطبية') }}</h3>
                                <p class="text-[10px] text-clinic-muted font-medium">{{ __('الأوسمة والجوائز البحثية والتقديرية من المؤسسات الطبية') }}</p>
                            </div>
                        </div>

                        <button type="button" @click="showAwardModal = true"
                                class="px-3 py-1.5 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-600 dark:text-amber-400 text-xs font-black flex items-center gap-1 transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">add</span>
                            <span>{{ __('إضافة تكريم') }}</span>
                        </button>
                    </div>

                    {{-- قائمة الجوائز الحالية --}}
                    <div class="space-y-2.5">
                        @forelse ($data['awards'] as $award)
                            <div class="p-3.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 flex items-start justify-between gap-3 text-start">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 flex items-center justify-center shrink-0 mt-0.5">
                                        <span class="material-symbols-outlined text-[18px]">military_tech</span>
                                    </div>
                                    <div class="space-y-0.5 min-w-0">
                                        <h4 class="text-xs font-bold text-clinic-text leading-snug">{{ $award->title }}</h4>
                                        <p class="text-[10px] text-clinic-muted">{{ $award->organization }} • <span class="font-mono font-bold">{{ $award->year }}</span></p>
                                    </div>
                                </div>

                                <form action="{{ route('mobile.doctor-admin.doctor-awards.destroy', $award->id) }}" method="POST" data-app-confirm="{{ __('هل أنت متأكد من رغبتك في حذف هذا التكريم؟') }}" data-app-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-500/10 transition-colors cursor-pointer" title="{{ __('حذف الجائزة') }}">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="p-6 rounded-2xl bg-clinic-bg-subtle border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                                {{ __('لا توجد جوائز أو تكريمات مسجلة حتى الآن.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 Modal: Add Certificate -->
        <div x-show="showCertModal" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div @click.away="showCertModal = false" class="bg-clinic-card border border-clinic-border rounded-3xl w-full max-w-md p-4 space-y-4 shadow-xl text-start">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-clinic-primary text-[18px]">school</span>
                        <span>{{ __('إضافة مؤهل أو شهادة أكاديمية') }}</span>
                    </h4>
                    <button type="button" @click="showCertModal = false" class="text-clinic-muted hover:text-clinic-text p-1">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form action="{{ route('mobile.doctor-admin.doctor-certificates.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('اسم الشهادة أو الدرجة العلمية:') }}</label>
                        <input type="text" name="name" required placeholder="{{ __('مثال: ماجستير أمراض القلب والأوعية الدموية') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('اسم الشهادة أو الدرجة العلمية') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" name="name_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('الجامعة أو الجهة المانحة:') }}</label>
                        <input type="text" name="institution" required placeholder="{{ __('مثال: جامعة عين شمس') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('الجامعة أو الجهة المانحة') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" name="institution_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('سنة التخرج أو الحصول على الشهادة:') }}</label>
                        <input type="number" name="year" required min="1960" max="{{ date('Y') + 2 }}" value="{{ date('Y') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center" />
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <button type="button" @click="showCertModal = false" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-muted hover:bg-clinic-bg-subtle">
                            {{ __('إلغاء') }}
                        </button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black shadow-xs">
                            {{ __('حفظ الشهادة') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 🔹 Modal: Add Award -->
        <div x-show="showAwardModal" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
            <div @click.away="showAwardModal = false" class="bg-clinic-card border border-clinic-border rounded-3xl w-full max-w-md p-4 space-y-4 shadow-xl text-start">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-amber-500 text-[18px]">military_tech</span>
                        <span>{{ __('إضافة جائزة أو تكريم طبي') }}</span>
                    </h4>
                    <button type="button" @click="showAwardModal = false" class="text-clinic-muted hover:text-clinic-text p-1">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form action="{{ route('mobile.doctor-admin.doctor-awards.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('مسمى الجائزة أو وسام التكريم:') }}</label>
                        <input type="text" name="title" required placeholder="{{ __('مثال: وسام التميز في جراحة القلب') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('مسمى الجائزة أو وسام التكريم') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" name="title_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('المؤسسة أو الجمعية المانحة:') }}</label>
                        <input type="text" name="organization" required placeholder="{{ __('مثال: الجمعية المصرية لأمراض القلب') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('المؤسسة أو الجمعية المانحة') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" name="organization_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('سنة التكريم:') }}</label>
                        <input type="number" name="year" required min="1960" max="{{ date('Y') + 2 }}" value="{{ date('Y') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center" />
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <button type="button" @click="showAwardModal = false" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-muted hover:bg-clinic-bg-subtle">
                            {{ __('إلغاء') }}
                        </button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black shadow-xs">
                            {{ __('حفظ التكريم') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile.layout>

@if(($settings['landing_chatbot_enabled'] ?? '1') == '1')
@php
    $chatData = [
        'welcome' => $txt('landing_chatbot_welcome'),
        'add_clinic' => $txt('landing_chatbot_add_clinic'),
        'packages' => $packages->map(fn ($p) => [
            'name' => $isAr ? $p->name : ($p->name_en ?: $p->name),
            'price' => number_format((float) $p->price, 0),
            'cycle' => $isAr
                ? (['monthly' => 'شهرياً', 'yearly' => 'سنوياً', 'quarterly' => 'ربع سنوي'][$p->billing_cycle] ?? 'شهرياً')
                : (['monthly' => 'mo', 'yearly' => 'yr', 'quarterly' => 'qtr'][$p->billing_cycle] ?? 'mo'),
        ])->values(),
        'features' => $items['feature_doctor']->map(fn ($f) => $f->localizedTitle($locale))->values(),
        'clinics' => ($clinicsPublic ?? collect())->map(fn ($c) => [
            'clinic' => $isAr ? $c->name : ($c->name_en ?: $c->name),
            'doctor' => $isAr ? $c->doctor_name : ($c->doctor_name_en ?: $c->doctor_name),
        ])->values(),
        'specialties' => ($specialtiesPublic ?? collect())->map(fn ($s) => $isAr ? $s->name : ($s->name_en ?: $s->name))->values(),
        'downloads' => [
            'gp_enabled' => ($settings['landing_google_play_enabled'] ?? '1') == '1' && !empty($settings['landing_google_play_url']),
            'gp_url' => $settings['landing_google_play_url'] ?? '',
            'as_enabled' => ($settings['landing_app_store_enabled'] ?? '1') == '1' && !empty($settings['landing_app_store_url']),
            'as_url' => $settings['landing_app_store_url'] ?? '',
        ],
        'contact' => [
            'about' => $txt('landing_footer_about'),
            'email' => $settings['landing_contact_email'] ?? '',
            'phone' => $settings['landing_contact_phone'] ?? '',
            'whatsapp' => $settings['landing_contact_whatsapp'] ?? '',
            'address' => $txt('landing_contact_address'),
        ],
    ];
@endphp

<div id="lp-chatbot-root"
     x-data="{
         open: false,
         wiggling: false,
         soundPlayed: false,
         data: {{ \Illuminate\Support\Js::from($chatData) }},
         messages: [],
         init() {
             this.messages.push({ from: 'bot', type: 'text', text: this.data.welcome });
             setTimeout(() => this.triggerEntrance(), 1750);
             const unlock = () => {
                 if (!this.soundPlayed && !this.open) {
                     this.playChime();
                 }
                 ['click', 'touchstart', 'keydown'].forEach(ev => window.removeEventListener(ev, unlock));
             };
             ['click', 'touchstart', 'keydown'].forEach(ev => window.addEventListener(ev, unlock, { once: true, passive: true }));
         },
         triggerEntrance() {
             this.wiggling = true;
             this.playChime();
             setTimeout(() => { this.wiggling = false; }, 1900);
         },
         playChime() {
             try {
                 const Ctx = window.AudioContext || window.webkitAudioContext;
                 if (!Ctx) return;
                 const ctx = new Ctx();
                 if (ctx.state === 'suspended') {
                     ctx.resume().catch(() => {});
                 }
                 if (ctx.state !== 'running') return;
                 const now = ctx.currentTime;
                 const playTone = (freq, start, dur) => {
                     const osc = ctx.createOscillator();
                     const gain = ctx.createGain();
                     osc.type = 'sine';
                     osc.frequency.setValueAtTime(freq, start);
                     gain.gain.setValueAtTime(0.001, start);
                     gain.gain.exponentialRampToValueAtTime(0.06, start + 0.02);
                     gain.gain.exponentialRampToValueAtTime(0.0001, start + dur);
                     osc.connect(gain);
                     gain.connect(ctx.destination);
                     osc.start(start);
                     osc.stop(start + dur);
                 };
                 playTone(784, now, 0.14);
                 playTone(1046.5, now + 0.11, 0.18);
                 this.soundPlayed = true;
             } catch (e) {}
         },
         ask(topic, label) {
             this.messages.push({ from: 'user', type: 'text', text: label });
             this.$nextTick(() => this.scrollBottom());
             setTimeout(() => {
                 this.messages.push({ from: 'bot', type: topic });
                 this.$nextTick(() => this.scrollBottom());
             }, 220);
         },
         scrollBottom() {
             if (this.$refs.body) {
                 this.$refs.body.scrollTop = this.$refs.body.scrollHeight;
             }
         },
         goToContact(prefillSubject) {
             this.open = false;
             const subj = document.getElementById('lp-subject');
             if (subj && prefillSubject) subj.value = prefillSubject;
             document.getElementById('contact')?.scrollIntoView({ behavior: 'smooth' });
         }
     }"
     class="fixed bottom-6 {{ $isAr ? 'right-5 sm:right-6' : 'left-5 sm:left-6' }} z-50">

    {{-- Circular Floating Chat Toggle Button --}}
    <button type="button"
            @click="open = !open; if (open) playChime();"
            :aria-expanded="open"
            :class="wiggling && !open ? 'lp-chat-wiggle' : ''"
            aria-label="{{ $isAr ? 'مساعد دلينيك التفاعلي' : 'Dlinic Interactive Assistant' }}"
            class="group relative w-14 h-14 rounded-full lp-btn-primary shadow-2xl hover:scale-110 transition flex items-center justify-center cursor-pointer lp-pulse-glow">
        <span class="material-symbols-outlined text-[26px]" x-text="open ? 'close' : 'smart_toy'">smart_toy</span>
        <span x-show="!open" class="absolute -top-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-emerald-400 border-2 border-white dark:border-slate-900 animate-pulse"></span>
    </button>

    {{-- Chat Window (Fixed above the button, centered on mobile, anchored on tablet/desktop) --}}
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         style="bottom: 5.75rem;"
         class="fixed inset-x-4 sm:inset-x-auto {{ $isAr ? 'sm:right-6' : 'sm:left-6' }} sm:w-[390px] max-h-[calc(100dvh-7.5rem)] z-50 lp-card rounded-3xl shadow-2xl flex flex-col overflow-hidden">

        {{-- Header --}}
        <div class="px-5 py-4 text-white flex items-center justify-between gap-3 shrink-0"
             style="background: linear-gradient(135deg, var(--lp-primary), var(--lp-accent));">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 shadow shrink-0">
                    <img src="{{ asset(\App\Support\LandingImage::webp('images/dlinic/Dlinic_Symbol_Transparent.png')) }}" alt="{{ $brandName }}" width="1103" height="727" loading="lazy" decoding="async" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="font-black text-sm">{{ $isAr ? 'مساعد دلينيك للأطباء' : 'Dlinic Clinic Assistant' }}</div>
                    <div class="text-[11px] text-sky-100 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
                        <span>{{ $isAr ? 'متاح الآن للرد الفوري' : 'Online • Instant Replies' }}</span>
                    </div>
                </div>
            </div>
            <button type="button" @click="open = false" class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        {{-- Messages Body --}}
        <div x-ref="body" class="flex-1 overflow-y-auto p-4 space-y-3 text-xs sm:text-sm" style="max-height: 360px;">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.from === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div :class="msg.from === 'user'
                            ? 'lp-btn-primary rounded-2xl rounded-ee-sm px-4 py-2.5 max-w-[85%] font-bold'
                            : 'lp-surface-alt border lp-border rounded-2xl rounded-ss-sm px-4 py-3 max-w-[92%] space-y-2'">

                        {{-- Plain Text --}}
                        <template x-if="msg.type === 'text'">
                            <div class="whitespace-pre-line leading-relaxed" x-text="msg.text"></div>
                        </template>

                        {{-- Packages Reply --}}
                        <template x-if="msg.type === 'packages'">
                            <div class="space-y-2">
                                <div class="font-extrabold lp-text-primary">{{ $isAr ? 'الباقات المتاحة حالياً:' : 'Active Plans:' }}</div>
                                <template x-if="data.packages.length === 0">
                                    <div class="lp-text-muted">{{ $isAr ? 'تواصل معنا لمعرفة الباقات المخصصة لعيادتك.' : 'Contact us for custom clinic pricing.' }}</div>
                                </template>
                                <template x-for="(pkg, i) in data.packages" :key="i">
                                    <div class="lp-card rounded-xl p-2.5 flex items-center justify-between gap-2">
                                        <span class="font-bold" x-text="pkg.name"></span>
                                        <span class="font-black lp-text-primary shrink-0" dir="ltr" x-text="pkg.price + ' {{ $isAr ? 'ج.م' : 'EGP' }} / ' + pkg.cycle"></span>
                                    </div>
                                </template>
                                <button type="button" @click="goToContact('{{ $isAr ? 'استفسار عن الباقات والاشتراك' : 'Plan Subscription Inquiry' }}')"
                                        class="w-full py-2 rounded-xl lp-btn-primary font-bold text-xs cursor-pointer">
                                    {{ $isAr ? 'اطلب باقتك الآن' : 'Request a Plan' }}
                                </button>
                            </div>
                        </template>

                        {{-- Doctor Features Reply --}}
                        <template x-if="msg.type === 'features'">
                            <div class="space-y-1.5">
                                <div class="font-extrabold lp-text-primary">{{ $isAr ? 'أبرز مميزات دلينيك للطبيب والعيادة:' : 'Key Clinic & Doctor Features:' }}</div>
                                <template x-for="(feat, i) in data.features" :key="i">
                                    <div class="flex items-start gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] lp-text-accent shrink-0 mt-0.5">check_circle</span>
                                        <span x-text="feat"></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Add Clinic Reply --}}
                        <template x-if="msg.type === 'add_clinic'">
                            <div class="space-y-2.5">
                                <div class="whitespace-pre-line leading-relaxed" x-text="data.add_clinic"></div>
                                <button type="button" @click="goToContact('{{ $isAr ? 'طلب إضافة عيادة جديدة' : 'New Clinic Onboarding Request' }}')"
                                        class="w-full py-2 rounded-xl lp-btn-primary font-bold text-xs cursor-pointer">
                                    {{ $isAr ? 'سجّل عيادتك الآن' : 'Register Your Clinic' }}
                                </button>
                            </div>
                        </template>

                        {{-- Public Clinics & Doctors Names ONLY --}}
                        <template x-if="msg.type === 'clinics'">
                            <div class="space-y-2">
                                <div class="font-extrabold lp-text-primary">{{ $isAr ? 'عيادات وأطباء على منظومة دلينيك:' : 'Clinics & Doctors on Dlinic:' }}</div>
                                <template x-if="data.clinics.length === 0">
                                    <div class="lp-text-muted">{{ $isAr ? 'قريباً سيتم عرض قائمة العيادات.' : 'Clinics directory coming soon.' }}</div>
                                </template>
                                <div class="max-h-40 overflow-y-auto space-y-1.5">
                                    <template x-for="(c, i) in data.clinics" :key="i">
                                        <div class="lp-card rounded-xl px-3 py-2">
                                            <div class="font-bold" x-text="c.clinic"></div>
                                            <div x-show="c.doctor" class="text-[11px] lp-text-muted" x-text="c.doctor"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Specialties Reply --}}
                        <template x-if="msg.type === 'specialties'">
                            <div class="space-y-2">
                                <div class="font-extrabold lp-text-primary">{{ $isAr ? 'التخصصات الطبية المدعومة:' : 'Supported Medical Specialties:' }}</div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="(sp, i) in data.specialties" :key="i">
                                        <span class="px-2.5 py-1 rounded-lg lp-card text-[11px] font-bold" x-text="sp"></span>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Download Links Reply --}}
                        <template x-if="msg.type === 'downloads'">
                            <div class="space-y-2">
                                <div class="font-extrabold lp-text-primary">{{ $isAr ? 'حمّل تطبيق دلينيك:' : 'Download Dlinic App:' }}</div>
                                <div class="flex flex-col gap-2">
                                    <template x-if="data.downloads.gp_enabled">
                                        <a :href="data.downloads.gp_url" target="_blank" rel="noopener noreferrer"
                                           class="py-2 px-3 rounded-xl bg-[#0B172A] text-white font-bold text-xs text-center">
                                            Google Play
                                        </a>
                                    </template>
                                    <template x-if="data.downloads.as_enabled">
                                        <a :href="data.downloads.as_url" target="_blank" rel="noopener noreferrer"
                                           class="py-2 px-3 rounded-xl lp-btn-primary font-bold text-xs text-center">
                                            App Store
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Contact & About Reply --}}
                        <template x-if="msg.type === 'contact'">
                            <div class="space-y-2">
                                <div class="font-extrabold lp-text-primary">{{ $isAr ? 'عن دلينيك وبيانات التواصل:' : 'About & Contact:' }}</div>
                                <div class="lp-text-muted leading-relaxed" x-text="data.contact.about"></div>
                                <div x-show="data.contact.email" class="font-bold" dir="ltr" x-text="'📧 ' + data.contact.email"></div>
                                <div x-show="data.contact.phone" class="font-bold" dir="ltr" x-text="'📞 ' + data.contact.phone"></div>
                                <div x-show="data.contact.address" class="lp-text-muted" x-text="'📍 ' + data.contact.address"></div>
                                <button type="button" @click="goToContact('')"
                                        class="w-full py-2 rounded-xl lp-btn-primary font-bold text-xs cursor-pointer mt-1">
                                    {{ $isAr ? 'افتح نموذج التواصل' : 'Open Contact Form' }}
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- Quick-Reply Buttons --}}
        <div class="p-3 border-t lp-border lp-surface-alt shrink-0">
            <div class="text-[11px] font-bold lp-text-muted mb-2">{{ $isAr ? 'اختر سؤالاً:' : 'Quick topics:' }}</div>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" @click="ask('packages', '{{ $isAr ? 'الباقات والأسعار' : 'Plans & Pricing' }}')"
                        class="px-2.5 py-1.5 rounded-xl lp-card text-[11px] font-bold hover:border-[var(--lp-primary)] transition cursor-pointer">
                    💎 {{ $isAr ? 'الباقات' : 'Plans' }}
                </button>
                <button type="button" @click="ask('features', '{{ $isAr ? 'المميزات' : 'Features' }}')"
                        class="px-2.5 py-1.5 rounded-xl lp-card text-[11px] font-bold hover:border-[var(--lp-primary)] transition cursor-pointer">
                    ⚡ {{ $isAr ? 'المميزات' : 'Features' }}
                </button>
                <button type="button" @click="ask('add_clinic', '{{ $isAr ? 'كيف أضيف عيادتي؟' : 'How to add my clinic?' }}')"
                        class="px-2.5 py-1.5 rounded-xl lp-card text-[11px] font-bold hover:border-[var(--lp-primary)] transition cursor-pointer">
                    🏥 {{ $isAr ? 'إضافة عيادة' : 'Add Clinic' }}
                </button>
                <button type="button" @click="ask('clinics', '{{ $isAr ? 'العيادات والأطباء' : 'Clinics & Doctors' }}')"
                        class="px-2.5 py-1.5 rounded-xl lp-card text-[11px] font-bold hover:border-[var(--lp-primary)] transition cursor-pointer">
                    👨‍⚕️ {{ $isAr ? 'العيادات والأطباء' : 'Clinics' }}
                </button>
                <button type="button" @click="ask('specialties', '{{ $isAr ? 'التخصصات' : 'Specialties' }}')"
                        class="px-2.5 py-1.5 rounded-xl lp-card text-[11px] font-bold hover:border-[var(--lp-primary)] transition cursor-pointer">
                    🩺 {{ $isAr ? 'التخصصات' : 'Specialties' }}
                </button>
                <button type="button" @click="ask('downloads', '{{ $isAr ? 'روابط التحميل' : 'Download Links' }}')"
                        class="px-2.5 py-1.5 rounded-xl lp-card text-[11px] font-bold hover:border-[var(--lp-primary)] transition cursor-pointer">
                    📲 {{ $isAr ? 'التحميل' : 'Download' }}
                </button>
                <button type="button" @click="ask('contact', '{{ $isAr ? 'عنّا والتواصل' : 'About & Contact' }}')"
                        class="px-2.5 py-1.5 rounded-xl lp-card text-[11px] font-bold hover:border-[var(--lp-primary)] transition cursor-pointer">
                    📞 {{ $isAr ? 'تواصل معنا' : 'Contact' }}
                </button>
            </div>
        </div>
    </div>
</div>
@endif

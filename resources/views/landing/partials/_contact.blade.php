<section id="contact" class="py-24 lp-surface-alt border-t lp-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="lp-card rounded-[2rem] overflow-hidden shadow-xl grid lg:grid-cols-12">
            {{-- Brand Gradient Info Panel --}}
            <div class="lg:col-span-5 p-8 sm:p-10 text-white flex flex-col justify-between space-y-8 relative overflow-hidden"
                 style="background: linear-gradient(155deg, var(--lp-primary), #062B63 85%);">
                <div class="space-y-4 relative z-10">
                    <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold bg-white/15 text-white">
                        {{ $isAr ? 'تواصل مباشر' : 'Direct Support' }}
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-black leading-tight">{{ $txt('landing_contact_title') }}</h2>
                    <p class="text-white/85 text-sm sm:text-base leading-relaxed">{{ $txt('landing_contact_subtitle') }}</p>
                </div>

                <div class="space-y-4 relative z-10">
                    @if(!empty($settings['landing_contact_email']))
                        <div class="rounded-2xl p-4 bg-white/10 border border-white/15 backdrop-blur-sm flex items-center justify-between gap-3"
                             x-data="{ copied: false }">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="material-symbols-outlined text-sky-300">mail</span>
                                <div class="min-w-0">
                                    <div class="text-[11px] text-white/70">{{ $isAr ? 'البريد الإلكتروني الرسمي' : 'Official App Email' }}</div>
                                    <a href="mailto:{{ $settings['landing_contact_email'] }}" class="font-bold text-sm truncate block text-white" dir="ltr">
                                        {{ $settings['landing_contact_email'] }}
                                    </a>
                                </div>
                            </div>
                            <button type="button"
                                    @click="navigator.clipboard?.writeText('{{ $settings['landing_contact_email'] }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-slate-900 hover:bg-sky-50 transition shrink-0 cursor-pointer">
                                <span x-text="copied ? '{{ $isAr ? 'تم النسخ' : 'Copied' }}' : '{{ $isAr ? 'نسخ' : 'Copy' }}'"></span>
                            </button>
                        </div>
                    @endif

                    @if(!empty($settings['landing_contact_phone']))
                        <div class="rounded-2xl p-4 bg-white/10 border border-white/15 flex items-center gap-3">
                            <span class="material-symbols-outlined text-sky-300">call</span>
                            <div>
                                <div class="text-[11px] text-white/70">{{ $isAr ? 'الهاتف' : 'Phone' }}</div>
                                <a href="tel:{{ $settings['landing_contact_phone'] }}" class="font-bold text-sm text-white" dir="ltr">{{ $settings['landing_contact_phone'] }}</a>
                            </div>
                        </div>
                    @endif

                    @if($txt('landing_contact_address'))
                        <div class="rounded-2xl p-4 bg-white/10 border border-white/15 flex items-center gap-3">
                            <span class="material-symbols-outlined text-sky-300">location_on</span>
                            <div>
                                <div class="text-[11px] text-white/70">{{ $isAr ? 'العنوان' : 'Location' }}</div>
                                <div class="font-bold text-sm text-white">{{ $txt('landing_contact_address') }}</div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Contact Form --}}
            @if(($settings['landing_contact_form_enabled'] ?? '1') == '1')
                <div class="lg:col-span-7 p-8 sm:p-10">
                    @if(session('landing_contact_success'))
                        <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-sm font-bold flex items-center gap-2">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span>{{ session('landing_contact_success') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-6 p-4 rounded-2xl bg-red-500/10 border border-red-500/30 text-red-600 dark:text-red-300 text-sm">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('landing.contact') }}" class="space-y-5" data-single-submit>
                        @csrf
                        {{-- Left empty by people; bots that fill it are ignored. --}}
                        <div aria-hidden="true" style="position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);white-space:nowrap;border:0"><input type="text" name="website" tabindex="-1" autocomplete="off" value=""></div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label for="lp-name" class="block text-xs font-extrabold mb-2">{{ $isAr ? 'الاسم الكامل' : 'Full Name' }} *</label>
                                <input id="lp-name" type="text" name="name" required value="{{ old('name') }}"
                                       class="w-full rounded-xl border lp-border bg-transparent px-4 py-3 text-sm focus:ring-2 focus:ring-[var(--lp-primary)] focus:border-transparent">
                            </div>
                            <div>
                                <label for="lp-email" class="block text-xs font-extrabold mb-2">{{ $isAr ? 'البريد الإلكتروني' : 'Email Address' }} *</label>
                                <input id="lp-email" type="email" name="email" required dir="ltr" value="{{ old('email') }}"
                                       class="w-full rounded-xl border lp-border bg-transparent px-4 py-3 text-sm focus:ring-2 focus:ring-[var(--lp-primary)] focus:border-transparent">
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label for="lp-phone" class="block text-xs font-extrabold mb-2">{{ $isAr ? 'رقم الهاتف (اختياري)' : 'Phone (Optional)' }}</label>
                                <input id="lp-phone" type="text" name="phone" dir="ltr" value="{{ old('phone') }}"
                                       class="w-full rounded-xl border lp-border bg-transparent px-4 py-3 text-sm focus:ring-2 focus:ring-[var(--lp-primary)] focus:border-transparent">
                            </div>
                            <div>
                                <label for="lp-subject" class="block text-xs font-extrabold mb-2">{{ $isAr ? 'الموضوع' : 'Subject' }}</label>
                                <input id="lp-subject" type="text" name="subject" value="{{ old('subject') }}"
                                       class="w-full rounded-xl border lp-border bg-transparent px-4 py-3 text-sm focus:ring-2 focus:ring-[var(--lp-primary)] focus:border-transparent">
                            </div>
                        </div>
                        <div>
                            <label for="lp-message" class="block text-xs font-extrabold mb-2">{{ $isAr ? 'رسالتك' : 'Message' }} *</label>
                            <textarea id="lp-message" name="message" rows="4" required
                                      class="w-full rounded-xl border lp-border bg-transparent px-4 py-3 text-sm focus:ring-2 focus:ring-[var(--lp-primary)] focus:border-transparent">{{ old('message') }}</textarea>
                        </div>
                        <button type="submit" class="w-full sm:w-auto px-9 py-3.5 rounded-2xl lp-btn-primary font-bold text-sm shadow-lg transition inline-flex items-center justify-center gap-2 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">send</span>
                            <span>{{ $isAr ? 'إرسال الرسالة' : 'Send Message' }}</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</section>

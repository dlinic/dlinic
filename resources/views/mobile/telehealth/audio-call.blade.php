<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>المكالمة الصوتية الطبية</x-slot:title>
    <div class="h-full flex flex-col bg-clinic-bg" dir="rtl">
        <x-mobile.header :showBack="true" :backUrl="$data['back_url'] ?? route('mobile.telehealth.chat')" title="المكالمة الصوتية الطبية" subtitle="HD Voice • اتصال مشفر" :showMenu="false" :showThemeToggle="false" />
        <div class="flex-1 p-5 flex items-center justify-center">
            <div class="w-full bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-4">
                <div class="mx-auto w-24 h-24 rounded-full bg-clinic-primary/10 flex items-center justify-center">
                    <span class="material-symbols-outlined text-4xl text-clinic-primary">support_agent</span>
                </div>
                <h2 class="text-base font-black text-clinic-text">جاري المحادثة الصوتية مع الطبيب</h2>
                <p class="text-xs text-clinic-muted">{{ $data['status'] ?? 'تبدأ المكالمة من موعد مؤكد بعد تفعيل خدمة الاتصال.' }}</p>
                <p class="text-xs text-clinic-muted">{{ $data['doctor_name'] ?? 'طبيب العيادة' }} · {{ $data['specialty'] ?? 'الاستشارات الطبية المتخصصة' }}</p>
                <div class="flex items-center justify-center gap-2 text-xs text-clinic-muted" id="audioCallTimer" aria-live="polite">00:00</div>
                <div id="audioEqualizerBars" class="flex justify-center gap-1" aria-label="مؤشر جودة الصوت">
                    @for($i = 0; $i < 8; $i++)<span class="w-1 rounded-full bg-clinic-primary" style="height: {{ 8 + (($i % 4) * 5) }}px"></span>@endfor
                </div>
                <div class="grid grid-cols-3 gap-2 pt-2">
                    <button type="button" id="toggleAudioMicBtn" class="rounded-xl border border-clinic-border py-3 text-xs font-bold">كتم الصوت</button>
                    <button type="button" id="toggleAudioSpeakerBtn" class="rounded-xl border border-clinic-border py-3 text-xs font-bold">مكبر الصوت</button>
                    <button type="button" id="endAudioCallBtn" class="rounded-xl bg-rose-600 text-white py-3 text-xs font-bold">إنهاء المكالمة الصوتية</button>
                </div>
                <p class="text-[11px] text-clinic-muted">مكالمة استشارة صوتية مباشرة ومشفرة بدون أي وسيط</p>
                <a href="{{ route('mobile.telehealth.video-call') }}" class="inline-flex text-clinic-primary text-xs font-black px-4 py-2.5 rounded-xl">الانتقال إلى مكالمة الفيديو</a>
                <div class="sr-only" aria-hidden="true">إنهاء المكالمة الصوتية تأكيد إنهاء المكالمة الاستمرار في المكالمة</div>
            </div>
        </div>
    </div>
</x-mobile.layout>

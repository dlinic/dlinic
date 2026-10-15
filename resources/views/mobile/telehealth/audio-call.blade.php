<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>المكالمة الصوتية الطبية - {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-slate-950 text-white" id="audioCallContainer">
        
        <!-- خلفية متدرجة سينمائية لحماية إضاءة الشاشة وتناسقها التام مع مكالمة الفيديو -->
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950/85 via-slate-950/70 to-slate-950/95 pointer-events-none"></div>

        <!-- 🔹 1. الهيدر العلوي وكبسولة الجودة والتشفير بتصميم زجاجي -->
        <x-mobile.telehealth.audio.audio-header 
            :backUrl="route('mobile.telehealth.chat')"
            :quality="$data['quality'] ?? 'HD Voice • اتصال مشفر'"
        />

        <!-- 🔹 2. الصورة الدائرية مع حلقات موجات الصوت التفاعلية والعداد -->
        <x-mobile.telehealth.audio.doctor-avatar-waves 
            :avatar="$data['avatar'] ?? asset('images/default-doctor.svg')"
            :doctorName="$data['doctor_name'] ?? 'طبيب العيادة'"
            :specialty="$data['specialty'] ?? 'الاستشارات الطبية المتخصصة'"
            :initialDuration="$data['call_duration'] ?? '12:45'"
            :statusText="$data['status_text'] ?? 'جاري المحادثة الصوتية مع الطبيب'"
        />

        <!-- 🔹 3. لوحة أزرار التحكم السفلية الزجاجية المتناسقة مع شاشة الفيديو -->
        <x-mobile.telehealth.audio.audio-controls 
            :videoUrl="route('mobile.telehealth.video-call')"
            :chatUrl="route('mobile.telehealth.chat')"
        />

        <!-- 🔹 4. مودال تأكيد إنهاء المكالمة المنزلق داخل إطار الهاتف -->
        <x-mobile.telehealth.audio.end-audio-call-modal />

    </div>

    <!-- 🔹 5. سكريبت التحكم التفاعلي بالمكالمة الصوتية والعداد المباشر -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const timerDisplay = document.getElementById('audioCallTimer');
        const statusText = document.getElementById('audioCallStatusText');
        const equalizerBars = document.getElementById('audioEqualizerBars');
        const btnMic = document.getElementById('toggleAudioMicBtn');
        const micIcon = document.getElementById('audioMicIcon');
        const micLabel = document.getElementById('audioMicLabel');
        const btnSpeaker = document.getElementById('toggleAudioSpeakerBtn');
        const speakerIcon = document.getElementById('audioSpeakerIcon');
        const speakerLabel = document.getElementById('audioSpeakerLabel');
        const btnEndCall = document.getElementById('endAudioCallBtn');

        // عناصر مودال إنهاء المكالمة
        const modalWrapper = document.getElementById('end-audio-modal-wrapper');
        const modalBackdrop = document.getElementById('end-audio-backdrop');
        const modalSheet = document.getElementById('end-audio-sheet');

        let isMuted = false;
        let isSpeakerOn = false;
        let callSeconds = {{ (int) ($data['initial_seconds'] ?? 765) }};

        // 🌟 1. عداد مدة المكالمة المباشر
        setInterval(function () {
            callSeconds++;
            const mins = String(Math.floor(callSeconds / 60)).padStart(2, '0');
            const secs = String(callSeconds % 60).padStart(2, '0');
            if (timerDisplay) {
                timerDisplay.textContent = `${mins}:${secs}`;
            }
        }, 1000);

        // 🌟 2. تبديل كتم الصوت (Mute)
        if (btnMic) {
            btnMic.addEventListener('click', function () {
                isMuted = !isMuted;
                if (micIcon) {
                    micIcon.textContent = isMuted ? 'mic_off' : 'mic';
                }
                if (micLabel) {
                    micLabel.textContent = isMuted ? 'صوت مكتوم' : 'كتم الصوت';
                }
                btnMic.classList.toggle('bg-rose-600/80', isMuted);
                btnMic.classList.toggle('border-rose-500/50', isMuted);
                btnMic.classList.toggle('text-rose-200', isMuted);
                btnMic.classList.toggle('bg-white/10', !isMuted);

                if (equalizerBars) {
                    equalizerBars.style.opacity = isMuted ? '0.15' : '1';
                }
                if (statusText) {
                    statusText.textContent = isMuted ? 'تم كتم المايكروفون الخاص بك' : 'جاري المحادثة الصوتية مع الطبيب';
                }
                if (window.showToast) {
                    window.showToast(isMuted ? 'تم كتم صوت المايكروفون' : 'تم تشغيل المايكروفون', 'info');
                }
            });
        }

        // 🌟 3. تبديل مكبر الصوت (Speaker)
        if (btnSpeaker) {
            btnSpeaker.addEventListener('click', function () {
                isSpeakerOn = !isSpeakerOn;
                if (speakerIcon) {
                    speakerIcon.textContent = isSpeakerOn ? 'volume_up' : 'hearing';
                }
                if (speakerLabel) {
                    speakerLabel.textContent = isSpeakerOn ? 'مكبر الصوت (نشط)' : 'سماعة الهاتف';
                }
                btnSpeaker.classList.toggle('bg-emerald-500/30', isSpeakerOn);
                btnSpeaker.classList.toggle('border-emerald-500/50', isSpeakerOn);
                btnSpeaker.classList.toggle('text-emerald-400', isSpeakerOn);
                btnSpeaker.classList.toggle('bg-white/10', !isSpeakerOn);

                if (window.showToast) {
                    window.showToast(isSpeakerOn ? 'تم تشغيل مكبر الصوت الخارجي' : 'تم التحويل إلى سماعة الأذن', 'info');
                }
            });
        }

        // 🌟 4. مودال إنهاء المكالمة
        window.openEndAudioModal = function () {
            if (!modalWrapper || !modalSheet || !modalBackdrop) return;
            modalWrapper.classList.remove('hidden');
            setTimeout(() => {
                modalBackdrop.classList.remove('opacity-0');
                modalSheet.classList.remove('translate-y-full');
            }, 10);
        };

        window.closeEndAudioModal = function () {
            if (!modalWrapper || !modalSheet || !modalBackdrop) return;
            modalBackdrop.classList.add('opacity-0');
            modalSheet.classList.add('translate-y-full');
            setTimeout(() => {
                modalWrapper.classList.add('hidden');
            }, 300);
        };

        if (btnEndCall) {
            btnEndCall.addEventListener('click', window.openEndAudioModal);
        }
    });
    </script>
</x-mobile.layout>

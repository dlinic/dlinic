@props([
    'doctorName' => 'د. أحمد خليل',
    'specialty' => 'استشاري أمراض القلب والقسطرة',
    'doctorAvatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80',
    'initialStatusText' => 'بانتظار انضمام الطرف الآخر للمكالمة...',
])

{{-- 
    ==============================================================================
    🩺 Remote Doctor Video Canvas & Waiting Room State Component
    ==============================================================================
--}}
<div class="absolute inset-0 z-0 bg-slate-950 flex items-center justify-center select-none overflow-hidden">
    <!-- فيديو الطرف الآخر (الطبيب) عند نجاح الاتصال المباشر -->
    <video id="remoteVideo" autoplay playsinline class="w-full h-full object-cover hidden transition-opacity duration-500"></video>

    <!-- شاشة الانتظار وبطاقة الطبيب المركزية -->
    <div id="remotePlaceholder" class="flex flex-col items-center justify-center text-center p-6 space-y-4 max-w-sm mx-auto z-10">
        <!-- الصورة الدائرية للطبيب مع حلقة التوهج -->
        <div class="relative mx-auto mb-1">
            <div class="absolute -inset-2 bg-emerald-500/20 rounded-full blur-xl animate-pulse"></div>
            <img src="{{ $doctorAvatar }}" 
                 alt="{{ $doctorName }}" 
                 class="relative w-28 h-28 rounded-full object-cover border-4 border-emerald-500/30 shadow-2xl shadow-emerald-500/20" />
            <span class="absolute bottom-1 right-1 w-5 h-5 rounded-full bg-emerald-500 border-2 border-slate-950 flex items-center justify-center shadow-xs">
                <span class="w-2 h-2 rounded-full bg-white"></span>
            </span>
        </div>

        <!-- اسم الطبيب وتخصصه -->
        <div>
            <h3 class="text-base sm:text-lg font-black text-white tracking-tight">{{ $doctorName }}</h3>
            <p class="text-xs text-slate-400 font-medium mt-1">{{ $specialty }}</p>
        </div>

        <!-- كبسولة حالة الاتصال الأنيقة -->
        <div class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-slate-900/80 backdrop-blur-md border border-white/10 text-xs text-emerald-400 shadow-sm max-w-full">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
            <span id="connectionStatusText" class="font-medium whitespace-nowrap">{{ $initialStatusText }}</span>
        </div>
    </div>

    <!-- طبقة التدرج اللوني العلوية والسفلية لحماية قراءة النصوص والأزرار -->
    <div class="absolute inset-0 bg-gradient-to-b from-slate-950/85 via-transparent to-slate-950/95 pointer-events-none"></div>
</div>

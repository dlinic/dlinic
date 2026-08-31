@props([
    'data' => []
])

<div class="bg-gradient-to-br from-teal-800 via-teal-900 to-slate-950 text-white rounded-3xl p-5 shadow-xl space-y-4 relative overflow-hidden border border-teal-500/40 select-none">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[24px] text-teal-300">health_and_safety</span>
            <span class="text-xs font-black tracking-wide text-white">{{ $data['provider'] ?? 'بوبا مصر' }}</span>
        </div>
        <span class="text-[9px] font-black px-2.5 py-0.5 rounded-full bg-emerald-500/30 text-emerald-300 border border-emerald-500/50 backdrop-blur-xs">
            {{ $data['status'] ?? 'ساري ونشط' }}
        </span>
    </div>

    <div class="pt-2">
        <span class="text-[10px] text-teal-200 block font-medium">رقم كارت التأمين:</span>
        <span class="text-sm font-bold font-mono tracking-widest block mt-0.5 text-white">{{ $data['card_number'] ?? '4482 0019 8492' }}</span>
    </div>

    <div class="pt-1 flex items-center justify-between text-xs border-t border-white/20">
        <div>
            <span class="text-[9px] text-teal-200 block">اسم المؤمن له:</span>
            <span class="font-bold block mt-0.5 text-white">{{ $data['patient_name'] ?? 'محمد عبد الله' }}</span>
        </div>
        <div class="text-left">
            <span class="text-[9px] text-teal-200 block">تاريخ الانتهاء:</span>
            <span class="font-bold font-mono block mt-0.5 text-white">{{ $data['expiry_date'] ?? '31 ديسمبر 2026' }}</span>
        </div>
    </div>
</div>

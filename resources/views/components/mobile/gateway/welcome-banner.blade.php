@props([
    'userName' => 'محمد',
    'doctorsCount' => 3,
    'description' => 'اختر الطبيب الذي ترغب في متابعة رعايتك الطبية معه الآن، أو قم بمسح كود الـ QR لإضافة طبيب جديد لحسابك.',
])

{{--
    ==============================================================================
    🌟 Gateway Welcome Banner Component
    Friendly greeting card showing patient name, registered count, and guidance.
    ==============================================================================
--}}
<div class="bg-gradient-to-l from-clinic-primary/[0.08] via-clinic-card to-clinic-card p-3.5 rounded-2xl border border-clinic-primary/20 space-y-1">
    <div class="flex items-center justify-between">
        <span class="text-xs font-black text-clinic-text">أهلاً بك يا {{ $userName }} 👋</span>
        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15">
            {{ $doctorsCount }} أطباء مسجلين
        </span>
    </div>
    <p class="text-[11px] text-clinic-muted leading-relaxed">
        {{ $description }}
    </p>
</div>

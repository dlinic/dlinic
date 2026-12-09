<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('مراقبة القياسات الحيوية') }}</x-slot:title>
    <x-mobile.header :showBack="true" :backUrl="route('mobile.doctor-admin.dashboard')" :title="__('مراقبة القياسات الحيوية')" :subtitle="__('قراءات الضغط والنبض التي سجلها المرضى')" :showMenu="true" :showThemeToggle="false" />
    <main class="p-4 space-y-3 text-right">
        <a href="{{ route('mobile.doctor-admin.lab-reports') }}" class="block rounded-2xl bg-clinic-primary-soft p-3 text-sm font-bold text-clinic-primary">{{ __('الانتقال إلى التحاليل والأشعة الواردة ←') }}</a>
        @forelse($readings as $reading)
            <article class="rounded-2xl border p-4 space-y-2 {{ $reading['is_critical'] ? 'border-red-400 bg-red-50 dark:bg-red-950/30' : 'border-clinic-border bg-clinic-card' }}">
                <div class="flex items-start justify-between gap-3">
                    <div><strong>{{ $reading['patient_name'] }}</strong><p class="text-xs text-clinic-muted">{{ $reading['patient_phone'] }}</p></div>
                    <span class="rounded-xl px-3 py-1 text-lg font-black {{ $reading['is_critical'] ? 'bg-red-100 text-red-700' : 'bg-clinic-bg-subtle' }}">{{ $reading['systolic'] }}/{{ $reading['diastolic'] }}</span>
                </div>
                @if($reading['is_critical'])<p class="font-bold text-red-700">{{ __('قراءة ضغط حرجة — تحتاج إلى مراجعة سريعة') }}</p>@endif
                <p class="text-sm text-clinic-muted">{{ __('النبض:') }} {{ $reading['heart_rate'] ?? $reading['pulse'] ?? __('غير مسجل') }} {{ __('نبضة/دقيقة') }}</p>
                @if(!empty($reading['created_at']))<time class="block text-xs text-clinic-muted">{{ \Illuminate\Support\Carbon::parse($reading['created_at'])->format('Y-m-d H:i') }}</time>@endif
                <a class="text-sm font-bold text-clinic-primary" href="{{ route('mobile.doctor-admin.patients.emr', $reading['patient_id']) }}">{{ __('فتح الملف الطبي للمريض ←') }}</a>
            </article>
        @empty
            <div class="rounded-2xl border border-clinic-border bg-clinic-card p-6 text-center text-sm text-clinic-muted">{{ __('لا توجد قراءات مسجلة حتى الآن.') }}</div>
        @endforelse
    </main>
</x-mobile.layout>

<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('صندوق التحاليل والأشعة الواردة') }}</x-slot:title>
    <x-mobile.header :showBack="true" :backUrl="route('mobile.doctor-admin.dashboard')" :title="__('التحاليل والأشعة الواردة')" :subtitle="__('تقارير المرضى المسجلة في العيادة')" :showMenu="true" :showThemeToggle="false" />
    <main class="p-4 space-y-3 text-start">
        <a href="{{ route('mobile.doctor-admin.vitals-monitor') }}" class="block rounded-2xl bg-clinic-primary-soft p-3 text-sm font-bold text-clinic-primary">{{ __('الانتقال إلى مراقبة القياسات الحيوية ←') }}</a>
        @forelse($reports as $report)
            <article class="rounded-2xl border border-clinic-border bg-clinic-card p-4 space-y-2">
                <div class="flex justify-between gap-3"><strong>{{ $report->title }}</strong><span class="text-xs text-clinic-muted">{{ $report->report_date?->format('Y-m-d') ?? $report->created_at?->format('Y-m-d') }}</span></div>
                <p class="text-sm">{{ __('المريض:') }} {{ $report->patient?->name ?? __('مريض غير محدد') }} @if($report->patient?->phone) <span class="text-clinic-muted">({{ $report->patient->phone }})</span> @endif</p>
                @if($report->lab_name)<p class="text-xs text-clinic-muted">{{ $report->lab_name }}</p>@endif
                @if($report->notes)<p class="text-sm text-clinic-muted">{{ $report->notes }}</p>@endif
                @if($report->file_url)<a class="inline-flex rounded-xl bg-clinic-primary px-4 py-2 text-sm font-bold text-white" href="{{ $report->file_url }}" target="_blank" rel="noopener">{{ __('عرض التقرير') }}</a>@endif
            </article>
        @empty
            <div class="rounded-2xl border border-clinic-border bg-clinic-card p-6 text-center text-sm text-clinic-muted">{{ __('لا توجد تقارير واردة حتى الآن.') }}</div>
        @endforelse
        @if(method_exists($reports, 'links'))<div>{{ $reports->links() }}</div>@endif
    </main>
</x-mobile.layout>

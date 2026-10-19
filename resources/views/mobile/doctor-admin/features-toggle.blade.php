<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تفعيل وتعطيل الميزات - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="التحكم في ميزات التطبيق" subtitle="تفعيل أو إيقاف خدمات العيادة" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">
            @foreach ($data['features'] as $feat)
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                    <div class="space-y-0.5 flex-1">
                        <h4 class="text-xs font-black text-clinic-text">{{ $feat['title'] }}</h4>
                        <p class="text-[10px] text-clinic-muted font-medium leading-relaxed">{{ $feat['desc'] }}</p>
                    </div>

                    <!-- سويتش التفعيل الفاخر -->
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" {{ $feat['enabled'] ? 'checked' : '' }} class="sr-only peer" />
                        <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                    </label>
                </div>
            @endforeach
        </div>
    </div>
</x-mobile.layout>

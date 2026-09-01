<x-mobile.layout :activeTab="'home'">
    <x-slot:title>نشر الفيديوهات والاستوري - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="نشر الفيديوهات والنصائح" subtitle="إدارة الاستوري والمحتوى الطبي" :showMenu="true" :showThemeToggle="true" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="border-2 border-dashed border-clinic-border rounded-2xl p-6 flex flex-col items-center justify-center space-y-2 cursor-pointer hover:border-clinic-primary/50 transition-colors">
                    <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[24px]">video_call</span>
                    </div>
                    <span class="text-xs font-black text-clinic-text">اختر مقطع فيديو لرفعه كاستوري</span>
                    <span class="text-[9px] text-clinic-muted font-mono">MP4, MOV (أقصى مدة 60 ثانية)</span>
                </div>
            </div>

            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">الفيديوهات المنشورة مؤخراً</h5>
                <div class="space-y-2">
                    @foreach ($data['published_stories'] as $story)
                        <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center justify-between">
                            <div>
                                <h6 class="text-xs font-black text-clinic-text">{{ $story['title'] }}</h6>
                                <span class="text-[9px] text-clinic-muted font-mono">{{ $story['views'] }} مشاهدة • {{ $story['date'] }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-rose-500 cursor-pointer">delete</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-mobile.layout>

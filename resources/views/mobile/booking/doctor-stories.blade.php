<x-mobile.layout :activeTab="'home'" :hideBottomNav="false">
    <x-slot:title>محتوى العيادة</x-slot:title>

    <div class="h-full flex flex-col overflow-hidden bg-clinic-bg" dir="rtl">
        <x-mobile.header :showBack="true" backUrl="/mobile/home" title="محتوى العيادة" subtitle="الفيديوهات المنشورة فعلياً" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            @if (empty($data['stories']))
                <div class="rounded-3xl border border-dashed border-clinic-border bg-clinic-card p-8 text-center space-y-2">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">video_library</span>
                    <h2 class="text-sm font-black text-clinic-text">لا توجد فيديوهات منشورة حالياً</h2>
                    <p class="text-xs text-clinic-muted">ستظهر هنا الفيديوهات التي تنشرها العيادة.</p>
                </div>
            @else
                @foreach ($data['stories'] as $story)
                    <article class="overflow-hidden rounded-3xl border border-clinic-border bg-clinic-card">
                        @if ($story['video_url'])
                            <video controls preload="metadata" class="w-full max-h-[420px] bg-black" aria-label="{{ $story['title'] }}">
                                <source src="{{ $story['video_url'] }}">
                            </video>
                        @else
                            <div class="flex h-40 items-center justify-center bg-clinic-bg-subtle text-clinic-muted">
                                <span class="material-symbols-outlined text-4xl">videocam_off</span>
                            </div>
                        @endif
                        <div class="space-y-2 p-4">
                            <h2 class="text-xs font-black text-clinic-text">{{ $story['title'] }}</h2>
                            @if ($data['clinic_name'])
                                <p class="text-[10px] text-clinic-muted">منشور من {{ $data['clinic_name'] }}</p>
                            @endif
                            <div class="flex items-center gap-4 border-t border-clinic-border pt-2 text-[10px] text-clinic-muted">
                                @if ($story['uploaded_at']) <span>{{ $story['uploaded_at'] }}</span> @endif
                                <span>{{ $story['views'] }} مشاهدة</span>
                                <span>{{ $story['likes'] }} إعجاب</span>
                                <span>{{ $story['duration'] }}</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            @endif

            @if ($data['clinic_id'])
                <a href="{{ route('mobile.booking', ['clinic_id' => $data['clinic_id']]) }}" class="block rounded-2xl bg-clinic-primary px-4 py-3 text-center text-xs font-black text-white">عرض مواعيد العيادة</a>
            @endif
        </div>
    </div>
</x-mobile.layout>

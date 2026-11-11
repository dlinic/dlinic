<x-mobile.layout :activeTab="'home'" :hideBottomNav="true">
    @php
        $doc = $doctor ?? null;
        $cleanDoctorName = $doc?->name ? preg_replace('/^(دكتور|د\.)\s+/u', '', $doc->name) : null;
        $doctorDisplayTitle = $cleanDoctorName ? 'د. ' . $cleanDoctorName : 'ملف الطبيب';
    @endphp
    <x-slot:title>
        {{ $doctorDisplayTitle }}@if (($clinic ?? null)?->name) - {{ $clinic->name }}@endif
    </x-slot:title>

    @if (! ($doctor ?? null) || ! ($clinic ?? null))
        <main class="min-h-full bg-clinic-bg p-5 flex flex-col items-center justify-center text-center">
            <span class="material-symbols-outlined text-4xl text-clinic-muted">medical_information</span>
            <h1 class="mt-3 text-base font-black text-clinic-text">ملف الطبيب غير متاح</h1>
            <p class="mt-1 max-w-xs text-xs leading-relaxed text-clinic-muted">
                لم يتم تحديد طبيب نشط ضمن عيادة حالية.
            </p>
            <a href="{{ route('mobile.workspaces') }}"
               class="mt-5 rounded-xl bg-clinic-primary px-4 py-2.5 text-xs font-bold text-white">
                اختيار العيادة
            </a>
        </main>
    @else
        <main class="min-h-full bg-clinic-bg pb-6">
            <header class="relative">
                <div class="absolute inset-x-0 top-0 z-10 flex items-center justify-between p-4">
                    <a href="{{ route('mobile.home', ['clinic_id' => $clinic->id]) }}"
                       aria-label="العودة"
                       class="flex h-10 w-10 items-center justify-center rounded-full border border-clinic-border bg-clinic-card/90 text-clinic-text">
                        <span class="material-symbols-outlined rtl:rotate-180">arrow_back</span>
                    </a>
                </div>
                <div class="flex h-64 items-end justify-center overflow-hidden bg-clinic-primary-soft">
                    <img src="{{ $doctor->avatar_url }}"
                         alt="{{ $doctor->name }}"
                         class="h-full w-full object-cover object-top">
                </div>
            </header>

            <section class="relative -mt-5 rounded-t-[28px] border-t border-clinic-border bg-clinic-card px-5 pb-5 pt-5">
                <h1 class="text-xl font-black text-clinic-text">{{ $doctorDisplayTitle !== 'ملف الطبيب' ? $doctorDisplayTitle : $doctor->name }}</h1>
                @if ($doctor->specialty || $doctor->title)
                    <p class="mt-1 text-sm font-semibold text-clinic-muted">
                        {{ collect([$doctor->title, $doctor->specialty])->filter()->implode(' · ') }}
                    </p>
                @endif
                <p class="mt-1 text-xs text-clinic-muted">{{ $clinic->name }}</p>

                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($doctor->experience_years)
                        <span class="rounded-full border border-clinic-border bg-clinic-bg-subtle px-3 py-1.5 text-xs text-clinic-text">
                            الخبرة: {{ $doctor->experience_years }} سنة
                        </span>
                    @endif
                    @if ($doctor->featured_certificate)
                        <span class="rounded-full border border-clinic-border bg-clinic-bg-subtle px-3 py-1.5 text-xs text-clinic-text">
                            {{ $doctor->featured_certificate }}
                        </span>
                    @endif
                    @if ($branches->isNotEmpty())
                        <span class="rounded-full border border-clinic-border bg-clinic-bg-subtle px-3 py-1.5 text-xs text-clinic-text">
                            {{ $branches->count() }} {{ $branches->count() === 1 ? 'فرع مسجل' : 'فروع مسجلة' }}
                        </span>
                    @endif
                </div>
            </section>

            @if ($doctor->bio)
                <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                    <h2 class="text-sm font-black text-clinic-text">نبذة الطبيب</h2>
                    <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-clinic-muted">{{ $doctor->bio }}</p>
                </section>
            @endif

            <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                <h2 class="text-sm font-black text-clinic-text">عروض وكوبونات العيادة الحالية</h2>
                @if ($coupons->isEmpty())
                    <p class="mt-2 text-xs text-clinic-muted">لا توجد عروض متاحة حالياً.</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($coupons as $coupon)
                            <article class="flex items-center justify-between gap-3 rounded-xl border border-clinic-border bg-clinic-bg-subtle p-3">
                                <div><p class="text-xs font-black text-clinic-primary" dir="ltr">{{ $coupon->code }}</p><p class="mt-1 text-[11px] text-clinic-muted">خصم {{ $coupon->discount_type === 'percentage' ? number_format((float) $coupon->discount_value, 0).'%' : number_format((float) $coupon->discount_value, 2).' ج.م' }}</p></div>
                                @if ($coupon->expires_at)<span class="text-[10px] text-clinic-muted">حتى {{ $coupon->expires_at->format('Y/m/d') }}</span>@endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                <h2 class="text-sm font-black text-clinic-text">الخدمات والأسعار</h2>
                @if (empty($services))
                    <p class="mt-2 text-xs text-clinic-muted">لا توجد خدمات منشورة لهذه العيادة حالياً.</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($services as $service)
                            @if (!isset($service['is_active']) || $service['is_active'])
                            <article class="rounded-xl border border-clinic-border bg-clinic-bg-subtle p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-xs font-bold text-clinic-text">{{ $service['title'] }}</h3>
                                        @if ($service['description'])
                                            <p class="mt-1 text-[11px] leading-relaxed text-clinic-muted">{{ $service['description'] }}</p>
                                        @endif
                                        @if ($service['duration'])
                                            <p class="mt-1 text-[10px] text-clinic-muted">المدة المسجلة: {{ $service['duration'] }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 text-xs font-black text-clinic-primary">{{ $service['price'] }}</span>
                                </div>
                                <a href="{{ $service['booking_url'] }}"
                                   class="mt-3 inline-flex rounded-lg bg-clinic-primary px-3 py-2 text-[11px] font-bold text-white">
                                    {{ $service['button_text'] }}
                                </a>
                            </article>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                <h2 class="text-sm font-black text-clinic-text">فروع العيادة</h2>
                @if ($branches->isEmpty())
                    <p class="mt-2 text-xs text-clinic-muted">لا توجد فروع نشطة مسجلة لهذه العيادة.</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($branches as $branch)
                            <article class="rounded-xl border border-clinic-border bg-clinic-bg-subtle p-3">
                                <h3 class="text-xs font-bold text-clinic-text">{{ $branch->name }}</h3>
                                @if ($branch->address)
                                    <p class="mt-1 text-[11px] text-clinic-muted">{{ $branch->address }}</p>
                                @endif
                                @if ($branch->phone)
                                    <a href="tel:{{ $branch->phone }}" class="mt-2 inline-block text-[11px] font-semibold text-clinic-primary" dir="ltr">
                                        {{ $branch->phone }}
                                    </a>
                                @endif
                                <a href="{{ route('mobile.booking', ['clinic_id' => $clinic->id, 'doctor_id' => $doctor->id, 'branch_id' => $branch->id]) }}"
                                   class="mt-3 inline-flex rounded-lg border border-clinic-primary/30 px-3 py-2 text-[11px] font-bold text-clinic-primary">
                                    عرض مواعيد هذا الفرع
                                </a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="sticky bottom-0 mt-4 border-t border-clinic-border bg-clinic-card/95 p-4 backdrop-blur">
                <a href="{{ route('mobile.booking', ['clinic_id' => $clinic->id, 'doctor_id' => $doctor->id]) }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl bg-clinic-primary px-4 py-3.5 text-sm font-black text-white">
                    <span class="material-symbols-outlined">calendar_month</span>
                    حجز موعد
                </a>
            </div>
        </main>
    @endif
</x-mobile.layout>

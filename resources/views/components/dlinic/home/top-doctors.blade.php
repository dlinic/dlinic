@php
    $staffDoctors = class_exists(\App\Models\ClinicStaff::class) && \Illuminate\Support\Facades\Schema::hasTable('clinic_staff')
        ? \App\Models\ClinicStaff::where('staff_type', 'doctor')->take(2)->get()
        : collect();

    if ($staffDoctors->isNotEmpty()) {
        $doctors = $staffDoctors->map(function($d) {
            return [
                'id' => $d->id,
                'name' => $d->name,
                'specialty' => $d->specialty ?? $d->title ?? 'استشاري التخصص المعالج',
                'rating' => '4.9',
                'reviews' => '120',
                'location' => 'فرع العيادة الرئيسي',
                'image' => $d->avatar ?? '/images/default-doctor.svg',
                'url' => '/mobile/doctor-profile',
                'bookingUrl' => '/mobile/booking',
            ];
        })->toArray();
    } else {
        $doctors = [
            [
                'id' => 1,
                'name' => 'طبيب العيادة المعالج',
                'specialty' => 'استشاري الرعاية والتشخيص الإكلينيكي',
                'rating' => '4.9',
                'reviews' => '180',
                'location' => 'فرع العيادة الرئيسي',
                'image' => '/images/default-doctor.svg',
                'url' => '/mobile/doctor-profile',
                'bookingUrl' => '/mobile/booking',
            ]
        ];
    }
@endphp

<section class="space-y-3">
    <!-- Header with "عرض التفاصيل" -->
    <div class="flex items-center justify-between px-1">
        <h2 class="text-sm font-black text-dlinic-text tracking-tight">
            طبيبك المعالج
        </h2>
        <a href="/mobile/doctor-profile" class="text-xs text-[#0875D1] font-bold hover:underline flex items-center gap-0.5">
            <span>عرض التفاصيل</span>
            <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        </a>
    </div>

    <!-- Doctor Cards Grid Matching Mockup -->
    <div class="grid grid-cols-2 gap-3">
        @foreach ($doctors as $doctor)
            <div class="bg-dlinic-card border border-dlinic-border rounded-[22px] overflow-hidden shadow-2xs hover:border-[#0875D1]/40 hover:shadow-md transition-all group flex flex-col justify-between">
                
                <!-- Doctor Image Container with Favorite Heart Button -->
                <div class="relative w-full aspect-[4/3] bg-slate-50 dark:bg-slate-800 overflow-hidden">
                    <img src="{{ $doctor['image'] }}" alt="{{ $doctor['name'] }}" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300" />
                    
                    <!-- Favorite Heart Icon Button -->
                    <button type="button" 
                            title="إضافة للمفضلة"
                            aria-label="إضافة للمفضلة"
                            class="absolute top-2.5 left-2.5 w-7 h-7 rounded-full bg-white/85 dark:bg-slate-900/85 backdrop-blur-xs text-slate-700 dark:text-slate-300 hover:text-rose-500 hover:bg-white flex items-center justify-center transition-all shadow-2xs cursor-pointer active:scale-90">
                        <span class="material-symbols-outlined text-[16px]">favorite_border</span>
                    </button>
                </div>

                <!-- Doctor Details Body -->
                <div class="p-3 space-y-2 flex-1 flex flex-col justify-between">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-1">
                            <a href="{{ $doctor['url'] }}" class="block truncate">
                                <h3 class="text-xs font-black text-dlinic-text group-hover:text-[#0875D1] transition-colors truncate">
                                    {{ $doctor['name'] }}
                                </h3>
                            </a>
                            <span class="material-symbols-outlined text-[14px] text-[#0875D1] shrink-0 fill" title="طبيب معتمد">verified</span>
                        </div>
                        <span class="text-[10px] text-dlinic-muted font-medium block truncate">
                            {{ $doctor['specialty'] }}
                        </span>
                    </div>

                    <!-- Rating & Reviews -->
                    <div class="flex items-center gap-1.5 text-[10px] pt-0.5">
                        <div class="flex items-center gap-0.5 text-amber-500 font-bold">
                            <span class="material-symbols-outlined text-[13px] fill">star</span>
                            <span>{{ $doctor['rating'] }}</span>
                        </div>
                        <span class="text-dlinic-muted font-medium">({{ $doctor['reviews'] }})</span>
                    </div>

                    <!-- Location Pin -->
                    <div class="flex items-center gap-1 text-[10px] text-dlinic-muted truncate pt-1 border-t border-dlinic-border/60">
                        <span class="material-symbols-outlined text-[13px] text-[#0875D1] shrink-0">location_on</span>
                        <span class="truncate">{{ $doctor['location'] }}</span>
                    </div>
                </div>

            </div>
        @endforeach
    </div>
</section>

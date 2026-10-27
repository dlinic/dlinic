<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>طوارئ العيادة والدعم العاجل - {{ $data['clinic_name'] ?? 'مجمع الأمل الطبي للأطفال' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.profile')"
                title="طوارئ الأطفال والدعم العاجل"
                subtitle="بروتوكول التعامل مع الحالات الطارئة للأطفال"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 Content -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            <!-- 1. Hero Emergency SOS Banner -->
            <x-mobile.profile.emergency-sos.hero-card
                :hotline="$data['emergency_hotline'] ?? '123'"
                :clinicPhone="$data['clinic_emergency_phone'] ?? '01099998888'"
            />

            <!-- 2. Immediate Guidelines Card -->
            <x-mobile.profile.emergency-sos.guidelines-card
                :guidelines="$data['immediate_guidelines'] ?? []"
            />

            <!-- 3. Direct Doctor Emergency Hotline -->
            @if(!empty($data['doctor_emergency_line']))
                <x-mobile.profile.emergency-sos.doctor-emergency-card
                    :doctorName="$data['doctor_name'] ?? 'طبيب العيادة المعالج'"
                    :phone="$data['doctor_emergency_line']"
                />
            @endif

            <!-- 4. Nearest Emergency Hospitals -->
            <x-mobile.profile.emergency-sos.hospitals-list
                :hospitals="$data['nearest_hospitals'] ?? []"
            />
        </div>
    </div>
</x-mobile.layout>


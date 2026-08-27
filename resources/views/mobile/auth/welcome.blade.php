@php
    $activeDoctor = [
        'id' => 1,
        'name' => 'عيادة د. أحمد خليل',
        'specialty' => 'العيادة الرقمية التخصصية',
        'description' => 'بوابتك الطبية الذكية لمتابعة صحة القلب، حجز المواعيد، واستشارات الفيديو المباشرة بكل أمان.',
        'icon' => 'cardiology',
        'image' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    ];
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>بوابة الدخول والتسجيل - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Header Bar -->
        <x-mobile.auth.header
            title="بوابة الدخول وإنشاء الحساب"
            subtitle="العيادة الرقمية"
            backUrl="/mobile/workspaces"
        />

        <!-- 🔹 2. Main Scrollable Container -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 flex flex-col justify-between text-center">

            <!-- Hero Brand Info -->
            <x-mobile.auth.clinic-brand-hero
                :clinicName="$activeDoctor['name']"
                :specialtyBadge="$activeDoctor['specialty']"
                :description="$activeDoctor['description']"
                :icon="$activeDoctor['icon']"
                :image="$activeDoctor['image']"
                workspacesUrl="/mobile/workspaces"
            />

            <!-- Actions & Links Group -->
            <x-mobile.auth.auth-options-group
                loginUrl="/mobile/login"
                registerUrl="/mobile/register"
                guestBookingUrl="/mobile/booking"
            />

            <!-- Terms & Privacy Compliance -->
            <x-mobile.auth.compliance-footer
                termsUrl="#"
                privacyUrl="#"
            />

        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/authWelcomePage.js'])
    @endpush
</x-mobile.layout>

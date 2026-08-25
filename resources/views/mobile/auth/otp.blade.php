@php
    $doctor = [
        'name' => 'عيادة د. أحمد خليل',
        'specialty' => 'استشاري أمراض القلب والأوعية الدموية',
        'image' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    ];
    $phone = '010 1234 5678';
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>التحقق من رمز OTP - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/login"
            title="التحقق من رمز OTP"
            subtitle="تسجيل الدخول السريع"
        />

        <!-- 🔹 2. Vertically Centered OTP Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-4 flex flex-col justify-center my-auto space-y-5 text-center">

            <!-- Doctor Brand & Phone Intro -->
            <x-mobile.auth.otp.intro
                :phone="$phone"
                :doctorName="$doctor['name']"
                :doctorSpecialty="$doctor['specialty']"
                :doctorImage="$doctor['image']"
                changePhoneUrl="/mobile/login"
            />

            <!-- 4-Digit Input Boxes -->
            <x-mobile.auth.otp.otp-digit-inputs
                :length="4"
                :defaultValues="['4', '8', '2', '1']"
            />

            <!-- Resend Countdown Timer -->
            <x-mobile.auth.otp.resend-timer
                :seconds="45"
            />

            <!-- Verify & Submit Action Button -->
            <x-mobile.auth.otp.submit-button
                text="تأكيد الدخول والمتابعة"
            />

        </div>

        <!-- 🔹 3. Bottom Security Trust Badge -->
        <div class="shrink-0 pb-3">
            <x-mobile.auth.otp.security-badge
                text="بياناتك الطبية مشفرة ومحمية بأعلى معايير الخصوصية الدولية"
            />
        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/loginOtpPage.js'])
    @endpush
</x-mobile.layout>

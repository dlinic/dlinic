@php
    $phone = '010 1234 5678';
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>التحقق من رمز OTP - تسجيل الدخول</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        
        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            backUrl="/mobile/login"
            title="التحقق من رمز OTP"
            subtitle="تسجيل الدخول السريع"
        />

        <!-- 🔹 2. Scrollable OTP Form Content (Starts from Top) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-5 pb-6 text-center">
            
            <!-- Phone Intro -->
            <x-mobile.auth.otp.intro 
                :phone="$phone"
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

            <!-- Unified Bottom Auth Link -->
            <div class="pt-1 text-center">
                <p class="text-xs text-clinic-muted font-bold">
                    تواجه مشكلة في كود التحقق؟
                    <a href="/mobile/login" class="text-clinic-primary font-black hover:underline mr-1 cursor-pointer">العودة للبدء</a>
                </p>
            </div>

        </div>

        <!-- 🔹 3. Pinned Bottom Security Trust Badge -->
        <div class="shrink-0 pb-3 pt-1 bg-clinic-bg/80 backdrop-blur-xs border-t border-clinic-border">
            <x-mobile.auth.security-badge 
                text="اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية"
            />
        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/loginOtpPage.js'])
    @endpush
</x-mobile.layout>

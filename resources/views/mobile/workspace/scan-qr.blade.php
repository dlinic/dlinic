@php
    $scannedDoctor = [
        'id' => 2,
        'code' => 'DR-QR-88219',
        'name' => __('mobile.scan_qr.sample_doctor_name'),
        'specialty' => __('mobile.scan_qr.sample_doctor_specialty'),
        'branches' => __('mobile.scan_qr.sample_doctor_branches'),
        'image' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=300&auto=format&fit=crop&q=80',
    ];
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.scan_qr.page_title') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/workspaces"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
            :title="__('mobile.scan_qr.header_title')"
            :subtitle="__('mobile.scan_qr.header_subtitle')"
        />

        <!-- 🔹 2. Scanner Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-start">

            <!-- Camera Viewport Scanner -->
            <x-mobile.scan-qr.camera-viewport
                :instructions="__('mobile.scan_qr.camera_instructions')"
                :hint="__('mobile.scan_qr.camera_hint')"
            />

            <!-- Scanned Doctor Preview Card (Hidden until resolved) -->
            <div id="scanned-doctor-preview-wrapper" class="hidden">
                <x-mobile.scan-qr.scanned-preview
                    :doctorId="$scannedDoctor['id']"
                    :doctorCode="$scannedDoctor['code']"
                    :doctorName="$scannedDoctor['name']"
                    :doctorSpecialty="$scannedDoctor['specialty']"
                    :doctorBranches="$scannedDoctor['branches']"
                    :doctorImage="$scannedDoctor['image']"
                    confirmUrl="/mobile/home"
                    workspacesUrl="/mobile/workspaces"
                />
            </div>

            <!-- Manual Code Entry Fallback -->
            <x-mobile.scan-qr.manual-input
                :title="__('mobile.scan_qr.manual_title')"
                :placeholder="__('mobile.scan_qr.manual_placeholder')"
            />

        </div>

    </div>
</x-mobile.layout>

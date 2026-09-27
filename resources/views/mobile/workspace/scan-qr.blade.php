@php
    $scannedDoctor = [
        'id' => null,
        'code' => '',
        'name' => '',
        'specialty' => '',
        'branches' => '',
        'image' => null,
    ];
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>مسح QR كود الطبيب - إضافة عيادة</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/workspaces"
            title="مسح QR كود الطبيب"
            subtitle="إضافة مساحة عمل وعيادة جديدة"
        />

        <!-- 🔹 2. Scanner Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-right">

            <!-- Camera Viewport Scanner -->
            <x-mobile.scan-qr.camera-viewport
                instructions="وجه الكاميرا نحو باركود عيادة الطبيب"
                hint="الموجود بلافتة العيادة، الروشتة، أو الكارت الشخصي"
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
                title="تعذر استخدام الكاميرا؟"
                placeholder="أدخل كود الطبيب (مثال: DR-88219)"
            />

        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/scanWorkspaceQrPage.js'])
    @endpush
</x-mobile.layout>

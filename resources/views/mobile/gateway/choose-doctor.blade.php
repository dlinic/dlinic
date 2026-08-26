@php
    $doctors = [
        [
            'id' => 1,
            'name' => 'د. أحمد خليل',
            'specialty' => 'استشاري أمراض القلب والأوعية الدموية',
            'fileNumber' => '8472',
            'branches' => 'عيادة المعادي والتجمع',
            'image' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
            'icon' => null,
            'isSelected' => true,
            'isLatest' => true,
            'isVerified' => true,
            'isOnline' => true,
        ],
        [
            'id' => 2,
            'name' => 'د. طارق السعيد',
            'specialty' => 'استشاري جراحة الكلى والمسالك البولية',
            'fileNumber' => '5120',
            'branches' => 'فرع المهندسين',
            'image' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=300&auto=format&fit=crop&q=80',
            'icon' => null,
            'isSelected' => false,
            'isLatest' => false,
            'isVerified' => true,
            'isOnline' => true,
        ],
        [
            'id' => 3,
            'name' => 'د. سارة عثمان',
            'specialty' => 'استشاري طب وجراحة الأطفال والرضع',
            'fileNumber' => '3190',
            'branches' => 'فرع التجمع الخامس',
            'image' => 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?w=300&auto=format&fit=crop&q=80',
            'icon' => null,
            'isSelected' => false,
            'isLatest' => false,
            'isVerified' => true,
            'isOnline' => true,
        ],
    ];
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>بوابة اختيار العيادة والطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            avatarIcon="hub"
            title="بوابة العيادات والأطباء"
            subtitle="اختر عيادة الطبيب لبدء الجلسة"
            actionIcon="qr_code"
            actionUrl="/mobile/scan-qr"
            actionText="مسح QR"
        />

        <!-- 🔹 2. Scrollable Selection Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-right">

            <!-- Welcome Guidance Banner -->
            <x-mobile.gateway.welcome-banner
                userName="محمد"
                :doctorsCount="count($doctors)"
                description="اختر الطبيب الذي ترغب في متابعة رعايتك الطبية معه الآن، أو قم بمسح كود الـ QR لإضافة طبيب جديد لحسابك."
            />

            <!-- Registered Doctors List -->
            <div class="space-y-2.5 pt-1" id="gateway-doctors-list">
                @foreach($doctors as $doc)
                    <x-mobile.gateway.doctor-card
                        :id="$doc['id']"
                        :name="$doc['name']"
                        :specialty="$doc['specialty']"
                        :fileNumber="$doc['fileNumber']"
                        :branches="$doc['branches']"
                        :image="$doc['image']"
                        :icon="$doc['icon']"
                        :isSelected="$doc['isSelected']"
                        :isLatest="$doc['isLatest']"
                        :isVerified="$doc['isVerified']"
                        :isOnline="$doc['isOnline']"
                    />
                @endforeach
            </div>

            <!-- Quick Add / Scan QR Card -->
            <x-mobile.gateway.scan-card
                scanUrl="/mobile/scan-qr"
                label="مسح كود QR لإضافة طبيب أو عيادة جديدة"
            />

        </div>

        <!-- 🔹 3. Sticky Action Bottom Bar -->
        <x-mobile.gateway.bottom-action
            targetUrl="/mobile/home"
            btnText="متابعة"
            caption="يمكنك التبديل بين الأطباء في أي وقت من التطبيق"
        />

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/gatewayPage.js'])
    @endpush
</x-mobile.layout>

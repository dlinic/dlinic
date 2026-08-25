@php
    $doctors = [
        [
            'id' => 1,
            'name' => 'د. أحمد خليل',
            'specialty' => 'استشاري أمراض القلب والأوعية الدموية',
            'fileNumber' => '8472',
            'branches' => 'عيادة المعادي والتجمع',
            'appointment' => 'موعد قادم الخميس',
            'image' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
            'icon' => null,
            'isSelected' => true,
            'isDefault' => true,
            'isVerified' => true,
        ],
        [
            'id' => 2,
            'name' => 'د. طارق السعيد',
            'specialty' => 'استشاري جراحة الكلى والمسالك البولية',
            'fileNumber' => '5120',
            'branches' => 'فرع المهندسين',
            'appointment' => null,
            'image' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=300&auto=format&fit=crop&q=80',
            'icon' => null,
            'isSelected' => false,
            'isDefault' => false,
            'isVerified' => true,
        ],
        [
            'id' => 3,
            'name' => 'د. سارة عثمان',
            'specialty' => 'استشاري طب وجراحة الأطفال والرضع',
            'fileNumber' => '3190',
            'branches' => 'فرع التجمع الخامس',
            'appointment' => null,
            'image' => 'https://images.unsplash.com/photo-1594824813629-57b1f3c39177?w=300&auto=format&fit=crop&q=80',
            'icon' => null,
            'isSelected' => false,
            'isDefault' => false,
            'isVerified' => true,
        ],
    ];
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>اختيار الطبيب والعيادة - مساحات العمل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        
        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            backUrl="/mobile/home"
            title="اختيار الطبيب والعيادة"
            subtitle="مساحات العمل المضافة (Workspaces)"
            actionIcon="qr_code"
            actionUrl="/mobile/scan-qr"
            actionText="مسح QR"
        />

        <!-- 🔹 2. Workspaces List Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-right">
            
            <!-- Welcome Banner -->
            <x-mobile.workspace.welcome-banner 
                :registeredCount="count($doctors)"
                title="اختر الطبيب لمتابعة الرعاية الطبية 👨‍⚕️"
                description="تم تحديد آخر طبيب قمت بزيارته افتراضياً. يمكنك التبديل بين أطبائك أو إضافة طبيب جديد عبر مسح الـ QR."
            />

            <!-- Doctor Workspaces Cards List -->
            <div class="space-y-2.5 pt-1" id="workspace-doctors-list">
                @foreach($doctors as $doctor)
                    <x-mobile.workspace.doctor-card
                        :id="$doctor['id']"
                        :name="$doctor['name']"
                        :specialty="$doctor['specialty']"
                        :fileNumber="$doctor['fileNumber']"
                        :branches="$doctor['branches']"
                        :appointment="$doctor['appointment']"
                        :image="$doctor['image']"
                        :icon="$doctor['icon']"
                        :isSelected="$doctor['isSelected']"
                        :isDefault="$doctor['isDefault']"
                        :isVerified="$doctor['isVerified']"
                    />
                @endforeach
            </div>

            <!-- QR Scanner Quick Card -->
            <x-mobile.workspace.scan-card 
                scanUrl="/mobile/scan-qr"
                label="مسح كود QR لإضافة طبيب أو عيادة جديدة"
            />

        </div>

        <!-- 🔹 3. Sticky Action Bottom Bar -->
        <x-mobile.workspace.bottom-action 
            targetUrl="/mobile/home"
            btnText="دخول للعيادة"
            caption="يمكنك التبديل بين الأطباء في أي وقت من القائمة الجانبية"
        />

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/workspaceSelectorPage.js'])
    @endpush
</x-mobile.layout>

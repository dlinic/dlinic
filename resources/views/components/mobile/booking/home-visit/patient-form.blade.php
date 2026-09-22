@props([
    'availableZones' => [],
    'selectedZone' => null,
    'defaultName' => 'محمد صابر إبراهيم',
    'defaultPhone' => '01012345678',
    'defaultAddress' => 'المعادي الجديدة - شارع النصر، عمارة 14، الدور الثالث، شقة 7',
    'defaultNotes' => '',
])

{{--
    ==============================================================================
    🌟 Home Visit Patient Information & Address Form Component
    Structured with 100% reusable atomic components (Select, Textarea, Phone)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3.5" id="home-visit-patient-container">
    <div class="flex items-center justify-between">
        <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">person_pin</span>
            <span>بيانات المريض والعنوان</span>
        </h3>
        <span class="text-[9px] text-clinic-muted font-bold bg-clinic-bg-subtle px-2 py-0.5 rounded-full border border-clinic-border">
            * حقول إلزامية
        </span>
    </div>

    <div class="space-y-3">
        <!-- 1. اسم المريض بالكامل (1px Border) -->
        <div class="space-y-1 text-right select-none">
            <label for="patient-name" class="text-xs font-bold text-clinic-text block">
                اسم المريض بالكامل <span class="text-rose-500">*</span>
            </label>
            <div
                class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary shadow-xs transition-all">
                <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0" aria-hidden="true">person</span>
                <input type="text"
                       id="patient-name"
                       name="patient_name"
                       value="{{ $defaultName }}"
                       placeholder="مثال: محمد صابر إبراهيم"
                       required
                       class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-none focus:ring-0 p-0 text-right"/>
            </div>
        </div>

        <!-- 2. رقم هاتف المريض المعتمد من Auth Component -->
        <x-mobile.auth.phone-field
            id="patient-phone"
            name="patient_phone"
            :value="$defaultPhone"
            label="رقم الهاتف للتواصل والتأكيد *"
            placeholder="01012345678"
            :required="true"
        />
        <span class="text-[9px] text-clinic-muted block font-medium -mt-2">سيتم الاتصال فوراً لتأكيد وصول الطاقم الطبي لموقعك.</span>

        <!-- 3. النطاق الجغرافي باستخدام Master UI Select Component الموحد -->
        <x-mobile.ui.select
            name="zone"
            id="patient-zone"
            label="المنطقة والنطاق الجغرافي"
            icon="pin_drop"
            :required="true"
            :options="$availableZones"
            :value="$selectedZone ?? ($availableZones[0] ?? '')"
        />

        <!-- 4. تفاصيل العنوان باستخدام Master UI Textarea Component الموحد -->
        <x-mobile.ui.textarea
            name="address_details"
            id="patient-address"
            label="تفاصيل العنوان ورقم العقار والشقة"
            icon="home_pin"
            :required="true"
            rows="2"
            placeholder="الشارع، رقم العمارة، الدور، الشقة، علامة مميزة..."
            :value="$defaultAddress"
        />

        <!-- 5. ملاحظات الحالة الصحية باستخدام Master UI Textarea Component الموحد -->
        <x-mobile.ui.textarea
            name="medical_notes"
            id="patient-notes"
            label="أعراض المريض أو ملاحظات للطبيب (اختياري)"
            icon="notes"
            rows="2"
            placeholder="أي شكوى صحية محددة أو تاريخ مرضي يود المريض إبلاغ الطبيب به مسبقاً..."
            :value="$defaultNotes"
        />
    </div>
</div>

<div class="bg-clinic-card sticky top-0 z-20 border-b border-clinic-border">
    <!-- Horizontal Swipeable & Draggable Tabs Strip (Single Line, No Wrapping) -->
    <div id="doctor-tabs-container" class="flex items-center gap-6 px-5 overflow-x-auto hide-scrollbar select-none cursor-grab active:cursor-grabbing touch-pan-x scroll-smooth">
        <!-- Tab 1: About & Specialties -->
        <button type="button" 
                data-on-click="switchDoctorTab('about')"
                id="tab-btn-about"
                class="doctor-tab-btn shrink-0 whitespace-nowrap py-3 border-b-2 border-clinic-primary text-clinic-primary font-black text-xs sm:text-sm transition-all flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">person</span>
            <span>نبذة وتخصصات</span>
        </button>

        <!-- Tab 2: Services & Pricing -->
        <button type="button" 
                data-on-click="switchDoctorTab('services')"
                id="tab-btn-services"
                class="doctor-tab-btn shrink-0 whitespace-nowrap py-3 border-b-2 border-transparent text-clinic-muted hover:text-clinic-text font-bold text-xs sm:text-sm transition-all flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">medical_information</span>
            <span>الخدمات والأسعار</span>
        </button>

        <!-- Tab 3: Branches & Schedule -->
        <button type="button" 
                data-on-click="switchDoctorTab('branches')"
                id="tab-btn-branches"
                class="doctor-tab-btn shrink-0 whitespace-nowrap py-3 border-b-2 border-transparent text-clinic-muted hover:text-clinic-text font-bold text-xs sm:text-sm transition-all flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">location_on</span>
            <span>الفروع والمواعيد</span>
        </button>
    </div>
</div>

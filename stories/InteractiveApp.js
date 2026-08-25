import { allScreenRenderers } from './GlobalRouter.js';

/**
 * 📱 Master Interactive App Simulator with Flow Navigator
 * يوفر تجربة سيميلاتور كاملة وتفاعلية 100% لجميع الشاشات مع خريطة مسارات علوية ذكية
 */
export const createInteractiveApp = ({ initialScreen = 'onboarding' } = {}) => {
    const root = document.createElement('div');
    root.className = 'interactive-app-wrapper flex flex-col items-center justify-start min-h-screen py-4 px-2 select-none font-cairo text-clinic-text max-w-5xl mx-auto';
    
    // شريط التنقل السريع وخريطة المسارات (Flow Navigator Bar)
    const navBar = document.createElement('div');
    navBar.className = 'w-full max-w-[430px] mb-4 bg-clinic-card border border-clinic-border rounded-3xl p-3 shadow-md space-y-2.5 text-right';
    navBar.innerHTML = `
        <div class="flex items-center justify-between border-b border-clinic-border pb-2 px-1">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-xs font-black text-clinic-text">خريطة مسارات التطبيق التفاعلي</span>
            </div>
            <span class="text-[10px] font-bold text-clinic-primary bg-clinic-primary/10 px-2 py-0.5 rounded-full">90+ شاشة متصلة</span>
        </div>

        <!-- فئات المسارات الرئيسية -->
        <div class="grid grid-cols-4 gap-1.5 text-[10px] font-bold">
            <button type="button" data-flow="patient" class="flow-tab-btn active py-1.5 px-2 rounded-xl bg-clinic-primary text-white text-center transition-all cursor-pointer">
                📱 المريض
            </button>
            <button type="button" data-flow="admin" class="flow-tab-btn py-1.5 px-2 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary text-center transition-all cursor-pointer">
                👑 الطبيب
            </button>
            <button type="button" data-flow="staff" class="flow-tab-btn py-1.5 px-2 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary text-center transition-all cursor-pointer">
                👩‍⚕️ الطاقم
            </button>
            <button type="button" data-flow="store" class="flow-tab-btn py-1.5 px-2 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary text-center transition-all cursor-pointer">
                🛍️ المتجر
            </button>
        </div>

        <!-- أزرار الشاشات السريعة للمسار النشط -->
        <div id="flow-screens-pills" class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-[11px]">
            <!-- سيتم توليدها برمجياً -->
        </div>
    `;

    const simulatorContainer = document.createElement('div');
    simulatorContainer.id = 'active-mobile-simulator';
    simulatorContainer.className = 'interactive-app-root flex flex-col items-center justify-center';
    
    const renderFn = allScreenRenderers[initialScreen] || allScreenRenderers.onboarding || allScreenRenderers.home;
    simulatorContainer.innerHTML = renderFn();

    root.appendChild(navBar);
    root.appendChild(simulatorContainer);

    // تعريف مسارات الشاشات المنظمة
    const flows = {
        patient: [
            { key: 'onboarding', label: '1. الترحيب' },
            { key: 'choose_doctor_gateway', label: '2. اختيار العيادة' },
            { key: 'login', label: '3. تسجيل الدخول' },
            { key: 'home', label: '4. الرئيسية' },
            { key: 'booking', label: '5. حجز كشف' },
            { key: 'payment', label: '6. سداد أونلاين' },
            { key: 'success', label: '7. تأكيد الحجز' },
            { key: 'ticket', label: '8. تذكرة الكشف' },
            { key: 'appointments', label: '9. المواعيد' },
            { key: 'prescriptions', label: '10. الروشتات' },
            { key: 'tracker', label: '11. قياس الضغط' },
            { key: 'chat', label: '12. الشات' },
            { key: 'video', label: '13. استشارة فيديو' },
            { key: 'profile', label: '14. الحساب' }
        ],
        admin: [
            { key: 'admin_dashboard', label: '1. لوحة تحكم الطبيب' },
            { key: 'admin_staff_list', label: '2. طاقم العيادة' },
            { key: 'admin_add_staff', label: '3. إضافة موظف' },
            { key: 'admin_branding', label: '4. هوية التطبيق' },
            { key: 'admin_features', label: '5. تفعيل الميزات' },
            { key: 'admin_branches', label: '6. الفروع والمواعيد' },
            { key: 'admin_services', label: '7. أسعار الخدمات' },
            { key: 'admin_rx_medicines', label: '8. بنك الأدوية' },
            { key: 'admin_printable_rx', label: '9. طباعة A5' },
            { key: 'admin_store_products', label: '10. مخزون المتجر' },
            { key: 'admin_store_orders', label: '11. طلبات التوصيل' },
            { key: 'admin_finance', label: '12. الخزينة والأرباح' },
            { key: 'admin_audit_log', label: '13. سجل الأمان' }
        ],
        staff: [
            { key: 'secretary_scanner', label: '1. باركود الاستقبال' },
            { key: 'nurse_vitals', label: '2. قياس العلامات الحيوية' },
            { key: 'staff_dashboard', label: '3. عيادة الطبيب' },
            { key: 'doctor_rx', label: '4. محرر الروشتة' }
        ],
        store: [
            { key: 'store_catalog', label: '1. كتالوج المتجر' },
            { key: 'product_detail', label: '2. تفاصيل المنتج' },
            { key: 'store_cart', label: '3. سلة المشتريات والدفع' },
            { key: 'order_tracking', label: '4. تتبع الشحنة' },
            { key: 'admin_store_products', label: '5. إدارة المخزون' },
            { key: 'admin_store_orders', label: '6. شحن الطلبات' }
        ]
    };

    let currentFlow = 'patient';

    // فحص المسار المبدئي
    for (const [fName, fList] of Object.entries(flows)) {
        if (fList.some(item => item.key === initialScreen)) {
            currentFlow = fName;
            break;
        }
    }

    const renderPills = (flowKey) => {
        const pillsContainer = navBar.querySelector('#flow-screens-pills');
        if (!pillsContainer) return;
        pillsContainer.innerHTML = '';
        
        const list = flows[flowKey] || flows.patient;
        list.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.nav = item.key;
            const isCurrent = (item.key === initialScreen);
            btn.className = `px-2.5 py-1 rounded-xl text-[10px] font-bold shrink-0 transition-all cursor-pointer ${
                isCurrent 
                    ? 'bg-clinic-primary text-white shadow-xs' 
                    : 'bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary hover:bg-clinic-primary/10'
            }`;
            btn.textContent = item.label;
            pillsContainer.appendChild(btn);
        });

        // تحديث تبويبات الفئات
        navBar.querySelectorAll('.flow-tab-btn').forEach(tb => {
            if (tb.dataset.flow === flowKey) {
                tb.className = 'flow-tab-btn active py-1.5 px-2 rounded-xl bg-clinic-primary text-white text-center transition-all cursor-pointer';
            } else {
                tb.className = 'flow-tab-btn py-1.5 px-2 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary text-center transition-all cursor-pointer';
            }
        });
    };

    // ربط نقر تبويبات المسار
    navBar.querySelectorAll('.flow-tab-btn').forEach(tb => {
        tb.addEventListener('click', (e) => {
            e.stopPropagation();
            const fKey = tb.dataset.flow;
            renderPills(fKey);
        });
    });

    renderPills(currentFlow);

    return root;
};

import { createInteractiveApp } from './InteractiveApp.js';

export default {
  title: '0. 🚀 التطبيق التفاعلي المباشر (Interactive Live App)/00_InteractiveApp (التطبيق التفاعلي الشامل وخريطة الشاشات)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createInteractiveApp(args),
  argTypes: {
    initialScreen: {
      control: 'select',
      options: [
        'home',
        'auth_welcome',
        'login',
        'register',
        'otp',
        'forgot_password',
        'new_password',
        'complete_medical_profile',
        'staff_dashboard',
        'doctor_rx',
        'secretary_scanner',
        'nurse_vitals',
        'admin_dashboard',
        'admin_staff_list',
        'admin_add_staff',
        'admin_branding',
        'admin_features',
        'admin_branches',
        'admin_services',
        'admin_rx_medicines',
        'admin_content',
        'admin_finance',
        'admin_reviews',
        'admin_notifications',
        'admin_audit_log',
        'admin_coupons',
        'admin_printable_rx',
        'admin_store_products',
        'admin_store_orders',
        'store_catalog',
        'product_detail',
        'store_cart',
        'order_tracking',
        'choose_doctor_gateway',
        'workspaces',
        'booking',
        'payment',
        'success',
        'appointments',
        'ticket',
        'invoice_receipt',
        'medicine_reminder',
        'offline_empty',
        'chat',
        'video',
        'prescriptions',
        'reports',
        'tracker',
        'history',
        'emergency',
        'services',
        'branches',
        'profile',
        'edit_profile',
        'family',
        'payment_methods',
        'insurance',
        'home_visit',
        'onboarding',
        'settings',
        'help',
        'articles',
        'nutrition',
        'referral',
        'credentials',
        'story',
      ],
      description: 'اختر الشاشة الافتراضية للبدء في التطبيق التفاعلي',
    },
  },
};

export const LiveFullAppStart = {
  args: {
    initialScreen: 'onboarding',
  },
  name: '🚀 1. رحلة التطبيق التفاعلي من البداية (Onboarding Flow)',
};

export const LiveHomeScreen = {
  args: {
    initialScreen: 'home',
  },
  name: '🏠 2. الصفحة الرئيسية للعيادة (Home Screen Flow)',
};

export const LiveDoctorAdminDashboard = {
  args: {
    initialScreen: 'admin_dashboard',
  },
  name: '👑 3. لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Hub)',
};

export const LiveDoctorStaffList = {
  args: {
    initialScreen: 'admin_staff_list',
  },
  name: '👥 4. إدارة الطاقم والموظفين (Staff Management)',
};

export const LiveDoctorAppBranding = {
  args: {
    initialScreen: 'admin_branding',
  },
  name: '🎨 5. تخصيص هوية وألوان التطبيق (Branding & Theme)',
};

export const LiveDoctorAppFeatures = {
  args: {
    initialScreen: 'admin_features',
  },
  name: '⚙️ 6. التحكم في ميزات التطبيق (Features Toggle)',
};

export const LiveDoctorBranches = {
  args: {
    initialScreen: 'admin_branches',
  },
  name: '🏢 7. إدارة الفروع ومواعيد العمل (Branches & Schedules)',
};

export const LiveDoctorServicesPricing = {
  args: {
    initialScreen: 'admin_services',
  },
  name: '🏷️ 8. إدارة الخدمات والأسعار والباقات (Services & Pricing)',
};

export const LiveDoctorRxMedicines = {
  args: {
    initialScreen: 'admin_rx_medicines',
  },
  name: '💊 9. بنك الأدوية والروشتة الإلكترونية (Rx Medicines Hub)',
};

export const LiveDoctorContent = {
  args: {
    initialScreen: 'admin_content',
  },
  name: '📱 10. محتوى التطبيق والمقالات والاستوري (Content & Stories)',
};

export const LiveDoctorFinance = {
  args: {
    initialScreen: 'admin_finance',
  },
  name: '💰 11. التقارير المالية والخزينة (Finance & Revenue)',
};

export const LiveDoctorReviews = {
  args: {
    initialScreen: 'admin_reviews',
  },
  name: '⭐ 12. تقييمات وآراء المرضى (Patient Reviews)',
};

export const LiveDoctorBroadcast = {
  args: {
    initialScreen: 'admin_notifications',
  },
  name: '📢 13. إرسال الإشعارات الجماعية (Broadcast Notifications)',
};

export const LiveDoctorAuditLog = {
  args: {
    initialScreen: 'admin_audit_log',
  },
  name: '🛡️ 14. سجل نشاط وتدقيق أمان العيادة (Audit Log)',
};

export const LiveDoctorPromoCoupons = {
  args: {
    initialScreen: 'admin_coupons',
  },
  name: '🏷️ 15. إدارة كوبونات الخصم والعروض (Promo Coupons)',
};

export const LiveDoctorPrintableRx = {
  args: {
    initialScreen: 'admin_printable_rx',
  },
  name: '🖨️ 16. معاينة وطباعة الروشتة الورقية A5 (Printable Rx)',
};

export const LiveMedicineReminder = {
  args: {
    initialScreen: 'medicine_reminder',
  },
  name: '⏰ 17. منبه وتتبع جرعات الدواء (Pill Reminder)',
};

export const LiveDigitalInvoice = {
  args: {
    initialScreen: 'invoice_receipt',
  },
  name: '🧾 18. الفاتورة الإلكترونية وإيصال السداد (Digital Invoice)',
};

export const LiveOfflineEmptyState = {
  args: {
    initialScreen: 'offline_empty',
  },
  name: '📴 19. الحالات الفارغة والأوفلاين (Offline & Empty States)',
};

export const LiveAuthJourney = {
  args: {
    initialScreen: 'auth_welcome',
  },
  name: '🔐 20. خيارات الدخول وإنشاء الحساب (Auth Welcome)',
};

export const LiveBookingFlow = {
  args: {
    initialScreen: 'booking',
  },
  name: '📅 21. رحلة حجز الكشف والدفع (Booking Flow)',
};

export const LiveDoctorExperience = {
  args: {
    initialScreen: 'staff_dashboard',
  },
  name: '🩺 22. لوحة تحكم الطبيب اليومية (Doctor Portal)',
};

export const LiveSecretaryReception = {
  args: {
    initialScreen: 'secretary_scanner',
  },
  name: '📲 23. استقبال العيادة والـ QR (Secretary Reception)',
};

export const LiveNurseIntake = {
  args: {
    initialScreen: 'nurse_vitals',
  },
  name: '🩺 24. تمريض وتسجيل القياسات (Nurse Intake)',
};

export const LivePrescriptions = {
  args: {
    initialScreen: 'prescriptions',
  },
  name: '💊 25. الروشتات وصرف الأدوية (Prescriptions)',
};

export const LiveWorkspaces = {
  args: {
    initialScreen: 'workspaces',
  },
  name: '🏥 26. اختيار الطبيب والعيادة (Doctor Workspaces)',
};

export const LiveChooseDoctorGateway = {
  args: {
    initialScreen: 'choose_doctor_gateway',
  },
  name: '👨‍⚕️ 27. اختيار الطبيب قبل الرئيسية (Choose Doctor Gateway)',
};

export const LiveQrScanning = {
  args: {
    initialScreen: 'scan_workspace_qr',
  },
  name: '📷 28. مسح QR كود الطبيب (Scan Doctor QR)',
};

export const LiveStoreCatalog = {
  args: {
    initialScreen: 'store_catalog',
  },
  name: '🛍️ 29. متجر مستلزمات العيادة للمريض (Clinic Store Catalog)',
};

export const LiveProductDetail = {
  args: {
    initialScreen: 'product_detail',
  },
  name: '🔍 30. تفاصيل المنتج الطبي وتوصية الطبيب (Product Details & Endorsement)',
};

export const LiveStoreCart = {
  args: {
    initialScreen: 'store_cart',
  },
  name: '🛒 31. سلة مشتريات المتجر وإتمام الطلب (Store Cart & Checkout)',
};

export const LiveStoreOrderTracking = {
  args: {
    initialScreen: 'order_tracking',
  },
  name: '📦 32. تتبع شحنة وتوصيل الطلب (Store Order Tracking)',
};

export const LiveAdminStoreProducts = {
  args: {
    initialScreen: 'admin_store_products',
  },
  name: '🏷️ 33. إدارة منتجات ومخزون المتجر للطبيب (Admin Products & Stock)',
};

export const LiveAdminStoreOrders = {
  args: {
    initialScreen: 'admin_store_orders',
  },
  name: '🚚 34. إدارة طلبات التوصيل والشحن للطبيب (Admin Store Orders)',
};

import { createInteractiveApp } from './InteractiveApp.js';

export default {
  title: '0_InteractiveApp (📱 التطبيق التفاعلي الشامل)',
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
        'choose_doctor_gateway',
        'workspaces',
        'booking',
        'payment',
        'success',
        'appointments',
        'ticket',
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

export const LiveAuthJourney = {
  args: {
    initialScreen: 'auth_welcome',
  },
  name: '🔐 14. خيارات الدخول وإنشاء الحساب (Auth Welcome)',
};

export const LiveBookingFlow = {
  args: {
    initialScreen: 'booking',
  },
  name: '📅 15. رحلة حجز الكشف والدفع (Booking Flow)',
};

export const LiveDoctorExperience = {
  args: {
    initialScreen: 'staff_dashboard',
  },
  name: '🩺 16. لوحة تحكم الطبيب اليومية (Doctor Portal)',
};

export const LiveSecretaryReception = {
  args: {
    initialScreen: 'secretary_scanner',
  },
  name: '📲 17. استقبال العيادة والـ QR (Secretary Reception)',
};

export const LiveNurseIntake = {
  args: {
    initialScreen: 'nurse_vitals',
  },
  name: '🩺 18. تمريض وتسجيل القياسات (Nurse Intake)',
};

export const LivePrescriptions = {
  args: {
    initialScreen: 'prescriptions',
  },
  name: '💊 19. الروشتات وصرف الأدوية (Prescriptions)',
};

export const LiveWorkspaces = {
  args: {
    initialScreen: 'workspaces',
  },
  name: '🏥 20. اختيار الطبيب والعيادة (Doctor Workspaces)',
};

export const LiveChooseDoctorGateway = {
  args: {
    initialScreen: 'choose_doctor_gateway',
  },
  name: '👨‍⚕️ 21. اختيار الطبيب قبل الرئيسية (Choose Doctor Gateway)',
};

export const LiveQrScanning = {
  args: {
    initialScreen: 'scan_workspace_qr',
  },
  name: '📷 22. مسح QR كود الطبيب (Scan Doctor QR)',
};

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

export const LiveAuthJourney = {
  args: {
    initialScreen: 'auth_welcome',
  },
  name: '🔐 3. خيارات الدخول وإنشاء الحساب (Auth Welcome)',
};

export const LiveBookingFlow = {
  args: {
    initialScreen: 'booking',
  },
  name: '📅 4. رحلة حجز الكشف والدفع (Booking Flow)',
};

export const LiveDoctorExperience = {
  args: {
    initialScreen: 'staff_dashboard',
  },
  name: '🩺 5. لوحة تحكم الطبيب (Doctor Portal)',
};

export const LiveSecretaryReception = {
  args: {
    initialScreen: 'secretary_scanner',
  },
  name: '📲 6. استقبال العيادة والـ QR (Secretary Reception)',
};

export const LiveNurseIntake = {
  args: {
    initialScreen: 'nurse_vitals',
  },
  name: '🩺 7. تمريض وتسجيل القياسات (Nurse Intake)',
};

export const LivePrescriptions = {
  args: {
    initialScreen: 'prescriptions',
  },
  name: '💊 8. الروشتات وصرف الأدوية (Prescriptions)',
};

export const LiveDoctorProfile = {
  args: {
    initialScreen: 'doctor_profile',
  },
  name: '👨‍⚕️ 9. بروفايل الطبيب والشهادات (Doctor Profile)',
};

export const LiveWorkspaces = {
  args: {
    initialScreen: 'workspaces',
  },
  name: '🏥 10. اختيار الطبيب والعيادة (Doctor Workspaces)',
};

export const LiveChooseDoctorGateway = {
  args: {
    initialScreen: 'choose_doctor_gateway',
  },
  name: '👨‍⚕️ 11. اختيار الطبيب قبل الرئيسية (Choose Doctor Gateway)',
};

export const LiveQrScanning = {
  args: {
    initialScreen: 'scan_workspace_qr',
  },
  name: '📷 12. مسح QR كود الطبيب (Scan Doctor QR)',
};

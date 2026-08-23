import '../resources/css/app.css';
import { handleGlobalClick } from '../stories/GlobalRouter.js';

// Global Interaction Router for Storybook
if (typeof window !== 'undefined') {
  window.addEventListener('click', handleGlobalClick, { capture: true });
}

// Ensure Google Fonts are loaded
if (typeof document !== 'undefined') {
  if (!document.getElementById('google-fonts-cairo')) {
    const fontCairo = document.createElement('link');
    fontCairo.id = 'google-fonts-cairo';
    fontCairo.rel = 'stylesheet';
    fontCairo.href = 'https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap';
    document.head.appendChild(fontCairo);
  }
  if (!document.getElementById('google-fonts-icons')) {
    const fontIcons = document.createElement('link');
    fontIcons.id = 'google-fonts-icons';
    fontIcons.rel = 'stylesheet';
    fontIcons.href = 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200';
    document.head.appendChild(fontIcons);
  }
}

/** @type { import('@storybook/html-vite').Preview } */
const preview = {
  parameters: {
    layout: 'centered',
    options: {
      storySort: {
        order: [
          '0_InteractiveApp (📱 التطبيق التفاعلي الشامل)',
          '1. التهيئة والدخول (Onboarding & Auth)',
          [
            '01_OnboardingWelcomeScreen (الترحيب والتهيئة الأولى)',
            '02_AuthWelcomeScreen (خيارات البداية والدخول)',
            '03_LoginScreen (تسجيل الدخول بكلمة المرور)',
            '04_RegisterScreen (إنشاء حساب مريض جديد)',
            '05_LoginOtpScreen (التحقق برمز الـ OTP)',
            '06_ForgotPasswordScreen (استعادة كلمة المرور)',
            '07_NewPasswordScreen (تعيين كلمة المرور الجديدة)',
            '08_CompleteMedicalProfileScreen (استكمال الملف الطبي الأولي)'
          ],
          '2. الاستكشاف والرئيسية (Home & Discovery)',
          [
            '09_HomeScreen (الصفحة الرئيسية للعيادة)',
            '10_DoctorProfileBranchesScreen (بروفايل الطبيب والفروع)',
            '11_DoctorCertificatesAwardsScreen (الشهادات والاعتمادات)',
            '12_ClinicServicesScreen (دليل خدمات وباقات العيادة)',
            '13_BranchLocatorMapScreen (فروع العيادة والاتجاهات)',
            '14_DoctorStoryVideoScreen (فيديوهات وستوري الطبيب)',
            '15_HealthArticlesTipsScreen (المقالات والتثقيف الصحي)',
            '16_ArticleDetailScreen (قراءة المقال الطبي)'
          ],
          '3. رحلة الحجز والجدولة (Booking & Scheduling)',
          [
            '17_BookingScreen (حجز موعد كشف عيادة)',
            '18_HomeVisitBookingScreen (طلب زيارة وكشف منزلي)',
            '19_WaitlistScreen (قائمة الانتظار الذكية)',
            '20_BookingPaymentScreen (ملخص الحجز والدفع)',
            '21_BookingSuccessScreen (نجاح الحجز والتأكيد)',
            '22_AppointmentDetailsScreen (تذكرة الموعد والباركود)',
            '23_MyAppointmentsScreen (قائمة مواعيدي)',
            '54_RealtimeQueueTrackerScreen (متابعة طابور العيادة اللحظي)',
            '55_RescheduleCancelAppointmentScreen (تعديل أو إلغاء الموعد)'
          ],
          '4. الرعاية الطبية والاستشارات (Clinical Care & Telehealth)',
          [
            '24_VideoConsultationScreen (استشارة الفيديو المباشرة)',
            '56_VideoCallWaitingRoomScreen (صالة انتظار وفحص مكالمة الفيديو)',
            '25_LiveChatScreen (المحادثة المباشرة وإرسال الفحوصات)',
            '26_PrescriptionsScreen (الروشتات والأدوية والجرعات)',
            '27_MedicationRefillRequestScreen (صرف وتوصيل الأدوية)',
            '28_LabReportsScreen (الفحوصات ورسم القلب والتحاليل)',
            '29_BloodPressureTrackerScreen (متابعة ضغط الدم والنبض)',
            '30_MedicalHistoryScreen (السجل المرضي والحساسية)',
            '31_DietNutritionGuideScreen (الحمية والتغذية لصحة القلب)',
            '32_EmergencySOSScreen (طوارئ القلب والدعم العاجل)',
            '36_PatientFeedbackSuggestionsScreen (ملاحظات ومقترحات المريض على الخدمة)'
          ],
          '5. الملف الشخصي والإعدادات (Profile & Settings)',
          [
            '34_PatientProfileScreen (حسابي والملف الشخصي)',
            '35_EditProfileScreen (تعديل الملف الشخصي والصحي)',
            '36_FamilyMembersScreen (أفراد العائلة والتابعين)',
            '37_PaymentMethodsScreen (طرق الدفع والبطاقات والمحافظ)',
            '38_InsurancePartnersScreen (التأمين الطبي المعتمد)',
            '39_ReferralProgramScreen (برنامج المكافآت والإحالة)',
            '40_AppSettingsScreen (إعدادات التطبيق والإشعارات والمظهر)',
            '41_HelpCenterFAQScreen (مركز المساعدة والأسئلة الشائعة)',
            '42_NotificationsCenterScreen (مركز التنبيهات والإشعارات)'
          ],
          '6. واجهات الطاقم والعيادة (Staff Portal)',
          [
            '42_StaffDoctorDashboardScreen (لوحة تحكم الطبيب ومتابعة الكشوفات)',
            '43_DoctorRxBuilderScreen (كتابة الروشتة والتشخيص من الطبيب)',
            '44_SecretaryQueueScannerScreen (استقبال العيادة ومسح باركود الـ QR)',
            '45_NurseVitalsIntakeScreen (تسجيل المؤشرات الحيوية للتمريض)',
            '47_StaffManagementScreen (إدارة طاقم العيادة والأدوار والصلاحيات)',
            '48_DoctorScheduleExceptionsScreen (جداول العمل والاستثناءات وإلغاء الأيام)',
            '49_StaffPatientsListScreen (سجل مرضى العيادة والملفات الطبية)',
            '50_ClinicRevenueReportScreen (تقرير الإيرادات والتحصيلات المالية)',
            '51_UploadClinicStoryScreen (إدارة ورفع ستوري وفيديوهات العيادة)',
            '52_StaffChatConversationsScreen (قائمة محادثات المرضى للطاقم)',
            '56_PatientFeedbackManagementScreen (متابعة ملاحظات واقتراحات المرضى للعيادة)',
            '58_WhatsAppTemplatesPreviewScreen (قوالب رسائل الواتساب التلقائية)'
          ],
          '7. عيادات Workspace المشتركة (Multi-Clinic System)',
          [
            '46_WorkspaceSelectorScreen (اختيار والتبديل بين عيادات Workspace)',
            '53_ScanWorkspaceQrScreen (مسح كود الـ QR لإضافة عيادة جديدة)'
          ],
          '8. المكونات الذرية (UI Components)',
          '*'
        ],
      },
    },
    controls: {
      matchers: {
        color: /(background|color)$/i,
        date: /Date$/i,
      },
    },
    backgrounds: {
      default: 'clinic-light',
      values: [
        { name: 'clinic-light', value: '#F8F9FF' },
        { name: 'clinic-dark', value: '#0B1326' },
      ],
    },
  },
  globalTypes: {
    theme: {
      name: 'Theme',
      description: 'Global theme for components (Light / Dark)',
      defaultValue: 'light',
      toolbar: {
        icon: 'circlehollow',
        items: [
          { value: 'light', icon: 'sun', title: 'Light Mode (الوضع الفاتح)' },
          { value: 'dark', icon: 'moon', title: 'Dark Mode (الوضع الداكن)' },
        ],
        showName: true,
      },
    },
  },
  decorators: [
    (Story, context) => {
      const theme = context.globals.theme || 'light';
      const root = document.documentElement;
      
      // ضبط اتجاه RTL والوضع الليلي/النهاري
      root.setAttribute('dir', 'rtl');
      root.setAttribute('lang', 'ar');
      
      if (theme === 'dark') {
        root.classList.add('dark');
      } else {
        root.classList.remove('dark');
      }
      
      return Story();
    },
  ],
};

export default preview;
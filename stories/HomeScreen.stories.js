import { createHomeScreen } from './HomeScreen.js';

export default {
  title: '3. رحلة المريض الرئيسية والحجز والمتابعة (Patient App & Core Journey)/HomeScreen (الصفحة الرئيسية للعيادة)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = createHomeScreen(args);

    // ربط الأحداث التفاعلية الحية داخل بيئة Storybook
    setTimeout(() => {
      const hamburgerBtn = wrapper.querySelector('#hamburger-menu-btn');
      const closeBtn = wrapper.querySelector('#close-drawer-btn');
      const backdrop = wrapper.querySelector('#drawer-backdrop');
      const drawerContainer = wrapper.querySelector('#side-drawer-container');
      const drawerPanel = wrapper.querySelector('#drawer-panel');
      const themeBtn = wrapper.querySelector('#theme-toggle-btn');
      const themeIcon = wrapper.querySelector('#theme-icon');

      const openDrawer = (e) => {
        if (e) e.preventDefault();
        if (drawerContainer && drawerPanel && backdrop) {
          drawerContainer.classList.remove('pointer-events-none');
          backdrop.classList.remove('opacity-0');
          backdrop.classList.add('opacity-100');
          drawerPanel.classList.remove('translate-x-full');
          drawerPanel.classList.add('translate-x-0');
        }
      };

      const closeDrawer = (e) => {
        if (e) e.preventDefault();
        if (drawerContainer && drawerPanel && backdrop) {
          drawerContainer.classList.add('pointer-events-none');
          backdrop.classList.add('opacity-0');
          backdrop.classList.remove('opacity-100');
          drawerPanel.classList.add('translate-x-full');
          drawerPanel.classList.remove('translate-x-0');
        }
      };

      if (hamburgerBtn) hamburgerBtn.addEventListener('click', openDrawer);
      if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
      if (backdrop) backdrop.addEventListener('click', closeDrawer);

      if (themeBtn) {
        themeBtn.addEventListener('click', (e) => {
          if (e) e.preventDefault();
          const isDark = document.documentElement.classList.toggle('dark');
          if (themeIcon) {
            themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
          }
        });
      }
    }, 50);

    return wrapper;
  },
  argTypes: {
    doctorName: { control: 'text' },
    doctorTitle: { control: 'text' },
    patientName: { control: 'text' },
    patientFileNo: { control: 'text' },
    currentBranch: { control: 'text' },
    bp: { control: 'text' },
    hr: { control: 'text' },
    upcomingDate: { control: 'text' },
    upcomingMonth: { control: 'text' },
    upcomingType: { control: 'text' },
    upcomingTime: { control: 'text' },
    upcomingBranch: { control: 'text' },
  },
};

/** 🔹 1. شاشة الهوم المطابقة لكود المشروع (Mirror from Project Code) */
export const Default = {
  name: '⭐ شاشة الهوم (نسخة مطابقة لكود المشروع)',
  args: {
    doctorName: 'د. أحمد خليل',
    doctorTitle: 'استشاري أمراض القلب والأوعية الدموية',
    doctorAvatar: 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    patientName: 'محمد عبد الله',
    patientFileNo: '#8472',
    currentBranch: 'فرع المعادي حتى 9:00 م',
    bp: '120/80',
    hr: '74 bpm',
    prescriptionsCount: '2 علاج نشط',
    upcomingDate: '19',
    upcomingMonth: 'أكتوبر',
    upcomingType: 'كشف استشاري ومتابعة القلب',
    upcomingDoctor: 'كشف حضوري بالعيادة',
    upcomingTime: 'الخميس 04:30 م',
    upcomingBranch: 'فرع المعادي',
    upcomingPrep: 'يرجى إحضار شريط الدواء الحالي ورسم القلب الأخير للكشف',
    tipTitle: 'أهمية قياس الضغط في أوقات الراحة',
    tipText: 'يُفضل دائماً أخذ قراءة ضغط الدم في الصباح بعد الاستيقاظ بربع ساعة، وتدوينها في سجلك الطبي بالتطبيق لمراجعتها معاً في كشفك القادم.',
  },
};

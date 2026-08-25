import { createStaffDoctorDashboardScreen } from './StaffDoctorDashboardScreen.js';

export default {
  title: '7. 👩‍⚕️ بوابة تشغيل واستقبال العيادة (Clinic Staff Operations)/03_StaffDoctorDashboardScreen (لوحة تحكم الطبيب السريرية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createStaffDoctorDashboardScreen(args),
  argTypes: {
    doctorName: { control: 'text' },
    activeBranch: { control: 'text' },
  },
};

export const DefaultDoctorDashboard = {
  args: {
    doctorName: 'د. أحمد خليل',
    activeBranch: 'فرع المعادي (الرئيسي)',
  },
};

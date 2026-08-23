import { createStaffDoctorDashboardScreen } from './StaffDoctorDashboardScreen.js';

export default {
  title: '6. واجهات الطاقم والعيادة (Staff Portal)/42_StaffDoctorDashboardScreen (لوحة تحكم الطبيب ومتابعة الكشوفات)',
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

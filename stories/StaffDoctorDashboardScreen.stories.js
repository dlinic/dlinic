import { createStaffDoctorDashboardScreen } from './StaffDoctorDashboardScreen.js';

export default {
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

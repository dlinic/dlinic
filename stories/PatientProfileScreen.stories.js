import { createPatientProfileScreen } from './PatientProfileScreen.js';

export default {
  title: '6. الحساب الشخصي وإعدادات المريض (Profile & Account Settings)/PatientProfileScreen (الملف الشخصي للمريض)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createPatientProfileScreen(args),
  argTypes: {
    patientName: { control: 'text' },
    phone: { control: 'text' },
    bloodType: { control: 'text' },
    isDarkMode: { control: 'boolean' },
    notificationsEnabled: { control: 'boolean' },
  },
};

export const DefaultProfile = {
  args: {
    patientName: 'محمد عبد الله',
    phone: '01012345678',
    fileNumber: '#8472',
    bloodType: 'O+',
    age: '45 سنة',
    isDarkMode: false,
    notificationsEnabled: true,
  },
};

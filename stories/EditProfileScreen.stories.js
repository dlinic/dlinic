import { createEditProfileScreen } from './EditProfileScreen.js';

export default {
  title: '6. الحساب الشخصي وإعدادات المريض (Profile & Account Settings)/EditProfileScreen (تعديل البيانات الشخصية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createEditProfileScreen(args),
  argTypes: {
    patientName: { control: 'text' },
    patientPhone: { control: 'text' },
    bloodType: { control: 'text' },
  },
};

export const DefaultEditProfile = {
  args: {
    patientName: 'محمد عبد الله',
    patientPhone: '01012345678',
    patientEmail: 'patient@myclinic.com',
    bloodType: 'O+',
    birthDate: '1982-05-14',
  },
};

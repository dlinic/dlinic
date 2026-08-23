import { createEditProfileScreen } from './EditProfileScreen.js';

export default {
  title: '5. الملف الشخصي والإعدادات (Profile & Settings)/35_EditProfileScreen (تعديل الملف الشخصي والصحي)',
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

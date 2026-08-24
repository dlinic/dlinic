import { createAppSettingsScreen } from './AppSettingsScreen.js';

export default {
  title: '6. الحساب الشخصي وإعدادات المريض (Profile & Account Settings)/AppSettingsScreen (إعدادات التطبيق والمظهر والأمان)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createAppSettingsScreen(args),
};

export const DefaultSettings = {};

import { createAppSettingsScreen } from './AppSettingsScreen.js';

export default {
  title: '5. الملف الشخصي والإعدادات (Profile & Settings)/40_AppSettingsScreen (إعدادات التطبيق والإشعارات والمظهر)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createAppSettingsScreen(args),
};

export const DefaultSettings = {};

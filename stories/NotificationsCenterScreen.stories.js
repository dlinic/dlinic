import { createNotificationsCenterScreen } from './NotificationsCenterScreen.js';

export default {
  title: '5. الملف الشخصي والإعدادات (Profile & Settings)/42_NotificationsCenterScreen (مركز التنبيهات والإشعارات)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createNotificationsCenterScreen(args),
  argTypes: {
    unreadCount: { control: 'number' },
  },
};

export const DefaultNotifications = {
  args: {
    unreadCount: 2,
  },
};

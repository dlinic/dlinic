import { createNotificationsCenterScreen } from './NotificationsCenterScreen.js';

export default {
  title: '6. الحساب الشخصي وإعدادات المريض (Profile & Account Settings)/NotificationsCenterScreen (مركز الإشعارات والتنبيهات)',
  undefined,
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

import { createNotificationsCenterScreen } from './NotificationsCenterScreen.js';

export default {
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

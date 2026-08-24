import { createMyAppointmentsScreen } from './MyAppointmentsScreen.js';

export default {
  title: '3. رحلة المريض الرئيسية والحجز والمتابعة (Patient App & Core Journey)/MyAppointmentsScreen (مواعيدي القادمة والسابقة)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createMyAppointmentsScreen(args),
  argTypes: {
    activeTab: {
      control: { type: 'select' },
      options: ['upcoming', 'past', 'cancelled'],
    },
    upcomingCount: { control: 'number' },
    pastCount: { control: 'number' },
    cancelledCount: { control: 'number' },
  },
};

export const UpcomingTab = {
  args: {
    activeTab: 'upcoming',
    upcomingCount: 2,
    pastCount: 5,
    cancelledCount: 1,
  },
};

export const PastTab = {
  args: {
    activeTab: 'past',
    upcomingCount: 2,
    pastCount: 5,
    cancelledCount: 1,
  },
};

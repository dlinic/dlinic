import { createMyAppointmentsScreen } from './MyAppointmentsScreen.js';

export default {
  title: '2. 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)/12_MyAppointmentsScreen (مواعيدي القادمة والسابقة)',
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

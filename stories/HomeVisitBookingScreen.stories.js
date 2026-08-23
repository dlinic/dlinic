import { createHomeVisitBookingScreen } from './HomeVisitBookingScreen.js';

export default {
  title: '3. رحلة الحجز والجدولة (Booking & Scheduling)/18_HomeVisitBookingScreen (طلب زيارة وكشف منزلي)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createHomeVisitBookingScreen(args),
  argTypes: {
    doctorName: { control: 'text' },
    visitFee: { control: 'number' },
  },
};

export const DefaultHomeVisit = {
  args: {
    doctorName: 'د. أحمد خليل',
    visitFee: 900,
  },
};

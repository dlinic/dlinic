import { createHomeVisitBookingScreen } from './HomeVisitBookingScreen.js';

export default {
  title: '2. 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)/07_HomeVisitBookingScreen (طلب الكشف والزيارة المنزلية)',
  undefined,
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

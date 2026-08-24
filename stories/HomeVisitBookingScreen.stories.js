import { createHomeVisitBookingScreen } from './HomeVisitBookingScreen.js';

export default {
  title: '5. الخدمات التفاعلية والتطبيب عن بُعد (Telehealth & Interactive Services)/HomeVisitBookingScreen (طلب الكشف والزيارة المنزلية)',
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

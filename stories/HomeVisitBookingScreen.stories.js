import { createHomeVisitBookingScreen } from './HomeVisitBookingScreen.js';

export default {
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

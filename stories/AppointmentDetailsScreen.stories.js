import { createAppointmentDetailsScreen } from './AppointmentDetailsScreen.js';

export default {
  title: '3. رحلة المريض الرئيسية والحجز والمتابعة (Patient App & Core Journey)/AppointmentDetailsScreen (تذكرة الكشف والباركود)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createAppointmentDetailsScreen(args),
  argTypes: {
    doctorName: { control: 'text' },
    ticketNumber: { control: 'text' },
  },
};

export const DefaultTicket = {
  args: {
    doctorName: 'د. أحمد خليل',
    ticketNumber: '#CL-94218',
  },
};

import { createAppointmentDetailsScreen } from './AppointmentDetailsScreen.js';

export default {
  title: '3. رحلة الحجز والجدولة (Booking & Scheduling)/22_AppointmentDetailsScreen (تذكرة الموعد والباركود)',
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

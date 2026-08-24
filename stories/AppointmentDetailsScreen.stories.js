import { createAppointmentDetailsScreen } from './AppointmentDetailsScreen.js';

export default {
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

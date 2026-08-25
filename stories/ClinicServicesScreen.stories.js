import { createClinicServicesScreen } from './ClinicServicesScreen.js';

export default {
  title: '2. 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)/02_ClinicServicesScreen (دليل خدمات وأسعار العيادة)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createClinicServicesScreen(args),
  argTypes: {
    selectedCategory: { control: 'text' },
  },
};

export const DefaultServices = {
  args: {
    selectedCategory: 'all',
  },
};

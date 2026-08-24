import { createClinicServicesScreen } from './ClinicServicesScreen.js';

export default {
  title: '5. الخدمات التفاعلية والتطبيب عن بُعد (Telehealth & Interactive Services)/ClinicServicesScreen (دليل خدمات وأسعار العيادة)',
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

import { createClinicServicesScreen } from './ClinicServicesScreen.js';

export default {
  title: '2. الاستكشاف والرئيسية (Home & Discovery)/12_ClinicServicesScreen (دليل خدمات وباقات العيادة)',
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

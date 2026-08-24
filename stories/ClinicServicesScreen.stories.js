import { createClinicServicesScreen } from './ClinicServicesScreen.js';

export default {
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

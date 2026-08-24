import { createEmergencySOSScreen } from './EmergencySOSScreen.js';

export default {
  title: '5. الخدمات التفاعلية والتطبيب عن بُعد (Telehealth & Interactive Services)/EmergencySOSScreen (طوارئ القلب والدعم العاجل)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createEmergencySOSScreen(args),
  argTypes: {
    doctorPhone: { control: 'text' },
    ambulanceNumber: { control: 'text' },
  },
};

export const DefaultSOS = {
  args: {
    doctorPhone: '01000000000',
    ambulanceNumber: '123',
  },
};

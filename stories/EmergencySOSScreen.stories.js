import { createEmergencySOSScreen } from './EmergencySOSScreen.js';

export default {
  title: '4. 💬 الاستشارات والتطبيب عن بُعد (Telehealth & Chat)/04_EmergencySOSScreen (طوارئ القلب والدعم العاجل)',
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

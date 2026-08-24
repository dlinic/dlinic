import { createNurseVitalsIntakeScreen } from './NurseVitalsIntakeScreen.js';

export default {
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createNurseVitalsIntakeScreen(args),
  argTypes: {
    patientName: { control: 'text' },
    queueNumber: { control: 'text' },
  },
};

export const DefaultNurseIntake = {
  args: {
    patientName: 'محمد عبد الله محمود',
    queueNumber: '05',
  },
};

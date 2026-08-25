import { createNurseVitalsIntakeScreen } from './NurseVitalsIntakeScreen.js';

export default {
  title: '7. 👩‍⚕️ بوابة تشغيل واستقبال العيادة (Clinic Staff Operations)/02_NurseVitalsIntakeScreen (تمريض العيادة وقياس المؤشرات الحيوية)',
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

import { createDoctorRxBuilderScreen } from './DoctorRxBuilderScreen.js';

export default {
  title: '7. 👩‍⚕️ بوابة تشغيل واستقبال العيادة (Clinic Staff Operations)/05_DoctorRxBuilderScreen (تحرير الروشتة الطبية الإلكترونية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createDoctorRxBuilderScreen(args),
  argTypes: {
    patientName: { control: 'text' },
    patientFileNo: { control: 'text' },
  },
};

export const DefaultRxBuilder = {
  args: {
    patientName: 'محمد عبد الله محمود',
    patientFileNo: '#8472',
  },
};

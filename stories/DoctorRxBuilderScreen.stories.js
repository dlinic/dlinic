import { createDoctorRxBuilderScreen } from './DoctorRxBuilderScreen.js';

export default {
  title: '6. واجهات الطاقم والعيادة (Staff Portal)/43_DoctorRxBuilderScreen (كتابة الروشتة والتشخيص من الطبيب)',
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

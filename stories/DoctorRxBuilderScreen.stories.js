import { createDoctorRxBuilderScreen } from './DoctorRxBuilderScreen.js';

export default {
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

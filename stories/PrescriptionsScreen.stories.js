import { createPrescriptionsScreen } from './PrescriptionsScreen.js';

export default {
  title: '4. السجلات والروشتات والمتابعة الطبية (Medical Records & Prescriptions)/PrescriptionsScreen (الروشتات الطبية الإلكترونية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createPrescriptionsScreen(args),
  argTypes: {
    activeCount: { control: 'number' },
    doctorName: { control: 'text' },
    doctorTitle: { control: 'text' },
  },
};

export const DefaultPrescriptions = {
  args: {
    activeCount: 3,
    doctorName: 'د. أحمد خليل',
    doctorTitle: 'استشاري أمراض القلب والأوعية الدموية',
  },
};

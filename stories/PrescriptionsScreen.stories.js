import { createPrescriptionsScreen } from './PrescriptionsScreen.js';

export default {
  title: '4. الرعاية الطبية والاستشارات (Clinical Care & Telehealth)/26_PrescriptionsScreen (الروشتات والأدوية والجرعات)',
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

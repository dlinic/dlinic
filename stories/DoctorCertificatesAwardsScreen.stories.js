import { createDoctorCertificatesAwardsScreen } from './DoctorCertificatesAwardsScreen.js';

export default {
  title: '2. الاستكشاف والرئيسية (Home & Discovery)/11_DoctorCertificatesAwardsScreen (الشهادات والاعتمادات)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createDoctorCertificatesAwardsScreen(args),
  argTypes: {
    doctorName: { control: 'text' },
    doctorTitle: { control: 'text' },
  },
};

export const DefaultCredentials = {
  args: {
    doctorName: 'د. أحمد خليل',
    doctorTitle: 'استشاري أمراض القلب والقسطرة التداخلية',
  },
};

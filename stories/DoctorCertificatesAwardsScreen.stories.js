import { createDoctorCertificatesAwardsScreen } from './DoctorCertificatesAwardsScreen.js';

export default {
  title: '5. الخدمات التفاعلية والتطبيب عن بُعد (Telehealth & Interactive Services)/DoctorCertificatesAwardsScreen (الشهادات والاعتمادات الطبية)',
  undefined,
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

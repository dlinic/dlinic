import { createDoctorCertificatesAwardsScreen } from './DoctorCertificatesAwardsScreen.js';

export default {
  title: '2. 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)/04_DoctorCertificatesAwardsScreen (الشهادات والاعتمادات الطبية)',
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

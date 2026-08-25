import { createChooseDoctorGatewayScreen } from './ChooseDoctorGatewayScreen.js';

export default {
  title: '1. 🏥 الترحيب والتهيئة واختيار العيادة (Onboarding & Setup)/02_ChooseDoctorGatewayScreen (بوابة اختيار الطبيب ومسح QR)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createChooseDoctorGatewayScreen(),
};

export const DefaultGateway = {};

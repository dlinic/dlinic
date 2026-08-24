import { createChooseDoctorGatewayScreen } from './ChooseDoctorGatewayScreen.js';

export default {
  title: '7. عيادات Workspace المشتركة (Multi-Clinic System)/54_ChooseDoctorGatewayScreen (شاشة اختيار الطبيب قبل الدخول للرئيسية ومسح QR)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createChooseDoctorGatewayScreen(),
};

export const DefaultGateway = {};

import { createChooseDoctorGatewayScreen } from './ChooseDoctorGatewayScreen.js';

export default {
  title: '2. بوابة اختيار الطبيب والعيادات المشتركة (Doctor Gateway & Workspaces)/ChooseDoctorGatewayScreen (بوابة اختيار الطبيب ومسح QR)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createChooseDoctorGatewayScreen(),
};

export const DefaultGateway = {};

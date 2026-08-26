import { createLoginScreen } from './LoginScreen.js';

export default {
  title: '1. 🏥 الترحيب والتهيئة واختيار العيادة (Onboarding & Setup)/06_LoginScreen (تسجيل الدخول برقم الهاتف)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createLoginScreen(args),
  argTypes: {
    phone: { control: 'text' },
  },
};

export const DefaultLogin = {
  args: {
    phone: '01012345678',
  },
};

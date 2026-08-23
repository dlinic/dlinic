import { createLoginScreen } from './LoginScreen.js';

export default {
  title: '1. التهيئة والدخول (Onboarding & Auth)/03_LoginScreen (تسجيل الدخول بكلمة المرور)',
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

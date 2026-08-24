import { createLoginScreen } from './LoginScreen.js';

export default {
  title: '1. شاشات الترحيب والتهيئة والدخول (Onboarding & Auth)/LoginScreen (تسجيل الدخول برقم الهاتف)',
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

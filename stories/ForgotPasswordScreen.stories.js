import { createForgotPasswordScreen } from './ForgotPasswordScreen.js';

export default {
  title: '1. شاشات الترحيب والتهيئة والدخول (Onboarding & Auth)/ForgotPasswordScreen (استعادة كلمة المرور)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createForgotPasswordScreen(args),
  argTypes: {
    phone: { control: 'text' },
  },
};

export const DefaultForgot = {
  args: {
    phone: '01012345678',
  },
};

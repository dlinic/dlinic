import { createForgotPasswordScreen } from './ForgotPasswordScreen.js';

export default {
  title: '1. التهيئة والدخول (Onboarding & Auth)/06_ForgotPasswordScreen (استعادة كلمة المرور)',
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

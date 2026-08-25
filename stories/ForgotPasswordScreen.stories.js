import { createForgotPasswordScreen } from './ForgotPasswordScreen.js';

export default {
  title: '1. 🏥 الترحيب والتهيئة واختيار العيادة (Onboarding & Setup)/09_ForgotPasswordScreen (استعادة كلمة المرور)',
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

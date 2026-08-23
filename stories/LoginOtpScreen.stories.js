import { createLoginOtpScreen } from './LoginOtpScreen.js';

export default {
  title: '1. التهيئة والدخول (Onboarding & Auth)/05_LoginOtpScreen (التحقق برمز الـ OTP)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createLoginOtpScreen(args),
  argTypes: {
    step: {
      control: { type: 'select' },
      options: ['phone', 'otp'],
    },
    phone: { control: 'text' },
    timer: { control: 'text' },
  },
};

export const EnterPhoneStep = {
  args: {
    step: 'phone',
    phone: '01012345678',
  },
};

export const EnterOtpStep = {
  args: {
    step: 'otp',
    phone: '01012345678',
    timer: '00:45',
  },
};

import { createReferralProgramScreen } from './ReferralProgramScreen.js';

export default {
  title: '6. الحساب الشخصي وإعدادات المريض (Profile & Account Settings)/ReferralProgramScreen (برنامج المكافآت ودعوة الأصدقاء)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createReferralProgramScreen(args),
  argTypes: {
    referralCode: { control: 'text' },
    points: { control: 'number' },
  },
};

export const DefaultReferral = {
  args: {
    referralCode: 'HEART-MOHAMED',
    points: 350,
  },
};

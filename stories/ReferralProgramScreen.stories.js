import { createReferralProgramScreen } from './ReferralProgramScreen.js';

export default {
  title: '5. الملف الشخصي والإعدادات (Profile & Settings)/39_ReferralProgramScreen (برنامج المكافآت والإحالة)',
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

import { createReferralProgramScreen } from './ReferralProgramScreen.js';

export default {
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

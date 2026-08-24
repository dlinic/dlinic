import { createLoginScreen } from './LoginScreen.js';

export default {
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

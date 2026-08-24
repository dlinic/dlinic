import { createAppSettingsScreen } from './AppSettingsScreen.js';

export default {
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createAppSettingsScreen(args),
};

export const DefaultSettings = {};

import { createBranchLocatorMapScreen } from './BranchLocatorMapScreen.js';

export default {
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createBranchLocatorMapScreen(args),
};

export const DefaultBranches = {};

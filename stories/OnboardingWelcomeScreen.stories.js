import { createOnboardingWelcomeScreen } from './OnboardingWelcomeScreen.js';

export default {
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createOnboardingWelcomeScreen(args),
};

export const DefaultOnboarding = {};

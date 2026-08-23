import { createOnboardingWelcomeScreen } from './OnboardingWelcomeScreen.js';

export default {
  title: '1. التهيئة والدخول (Onboarding & Auth)/01_OnboardingWelcomeScreen (الترحيب والتهيئة الأولى)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createOnboardingWelcomeScreen(args),
};

export const DefaultOnboarding = {};

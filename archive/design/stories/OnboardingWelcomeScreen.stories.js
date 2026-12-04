import { createOnboardingWelcomeScreen } from './OnboardingWelcomeScreen.js';

export default {
  title: '1. 🏥 الترحيب والتهيئة واختيار العيادة (Onboarding & Setup)/01_OnboardingWelcomeScreen (شاشة الترحيب والبداية)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createOnboardingWelcomeScreen(args),
};

export const DefaultOnboarding = {};

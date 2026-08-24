import { createWaitlistScreen } from './WaitlistScreen.js';

export default {
  title: '3. رحلة المريض الرئيسية والحجز والمتابعة (Patient App & Core Journey)/WaitlistScreen (قائمة الانتظار الذكية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createWaitlistScreen(args),
  argTypes: {
    selectedBranch: {
      control: { type: 'select' },
      options: ['1', '2', '3'],
    },
    selectedDay: {
      control: { type: 'select' },
      options: ['any', 'sat', 'mon', 'wed', 'thu'],
    },
    selectedPeriod: {
      control: { type: 'select' },
      options: ['morning', 'evening', 'any'],
    },
    isEmergency: { control: 'boolean' },
  },
};

export const NormalWaitlist = {
  args: {
    selectedBranch: '1',
    selectedDay: 'any',
    selectedPeriod: 'evening',
    isEmergency: false,
  },
};

export const EmergencyWaitlist = {
  args: {
    selectedBranch: '1',
    selectedDay: 'any',
    selectedPeriod: 'any',
    isEmergency: true,
  },
};

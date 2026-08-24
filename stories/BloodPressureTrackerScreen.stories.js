import { createBloodPressureTrackerScreen } from './BloodPressureTrackerScreen.js';

export default {
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createBloodPressureTrackerScreen(args),
  argTypes: {
    latestBP: { control: 'text' },
    latestHR: { control: 'text' },
    status: { control: 'text' },
  },
};

export const DefaultTracker = {
  args: {
    latestBP: '120/80',
    latestHR: '74 bpm',
    status: 'طبيعي ومثالي',
  },
};

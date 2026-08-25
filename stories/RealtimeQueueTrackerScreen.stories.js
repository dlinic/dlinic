import { createRealtimeQueueTrackerScreen } from './RealtimeQueueTrackerScreen.js';

export default {
  title: '2. 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)/11_RealtimeQueueTrackerScreen (تتبع طابور العيادة والدور اللحظي)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createRealtimeQueueTrackerScreen(args),
  argTypes: {
    currentServing: { control: 'text' },
    patientQueueNo: { control: 'text' },
    estimatedMinutes: { control: 'number' },
  },
};

export const DefaultQueueTracker = {
  args: {
    currentServing: '04',
    patientQueueNo: '06',
    estimatedMinutes: 15,
  },
};

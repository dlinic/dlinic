import { createLabReportsScreen } from './LabReportsScreen.js';

export default {
  title: '4. الرعاية الطبية والاستشارات (Clinical Care & Telehealth)/28_LabReportsScreen (الفحوصات ورسم القلب والتحاليل)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createLabReportsScreen(args),
  argTypes: {
    totalReports: { control: 'number' },
    lastUpdate: { control: 'text' },
  },
};

export const DefaultReports = {
  args: {
    totalReports: 4,
    lastUpdate: '12 أكتوبر 2026',
  },
};

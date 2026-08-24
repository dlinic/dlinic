import { createLabReportsScreen } from './LabReportsScreen.js';

export default {
  title: '4. السجلات والروشتات والمتابعة الطبية (Medical Records & Prescriptions)/LabReportsScreen (التحاليل والفحوصات وتقارير الأشعة)',
  undefined,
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

import { createMedicalHistoryScreen } from './MedicalHistoryScreen.js';

export default {
  title: '4. الرعاية الطبية والاستشارات (Clinical Care & Telehealth)/30_MedicalHistoryScreen (السجل المرضي والحساسية)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createMedicalHistoryScreen(args),
  argTypes: {
    patientName: { control: 'text' },
    fileNumber: { control: 'text' },
  },
};

export const DefaultHistory = {
  args: {
    patientName: 'محمد عبد الله',
    fileNumber: '#8472',
    lastUpdated: '15 أكتوبر 2026',
  },
};

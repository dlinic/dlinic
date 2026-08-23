import { createMedicationRefillRequestScreen } from './MedicationRefillRequestScreen.js';

export default {
  title: '4. الرعاية الطبية والاستشارات (Clinical Care & Telehealth)/27_MedicationRefillRequestScreen (صرف وتوصيل الأدوية)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createMedicationRefillRequestScreen(args),
};

export const DefaultRefill = {};

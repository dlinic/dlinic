import { createMedicationRefillRequestScreen } from './MedicationRefillRequestScreen.js';

export default {
  title: '4. السجلات والروشتات والمتابعة الطبية (Medical Records & Prescriptions)/MedicationRefillRequestScreen (طلب تكرار وصرف الدواء)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createMedicationRefillRequestScreen(args),
};

export const DefaultRefill = {};

import { createMedicationRefillRequestScreen } from './MedicationRefillRequestScreen.js';

export default {
  title: '3. 🩺 السجلات والروشتات والمتابعة الطبية (Medical Records)/06_MedicationRefillRequestScreen (طلب تكرار وصرف الدواء)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createMedicationRefillRequestScreen(args),
};

export const DefaultRefill = {};

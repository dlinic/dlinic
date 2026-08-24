import { createMedicationRefillRequestScreen } from './MedicationRefillRequestScreen.js';

export default {
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createMedicationRefillRequestScreen(args),
};

export const DefaultRefill = {};

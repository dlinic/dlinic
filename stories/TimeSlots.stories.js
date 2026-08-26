import { createTimeSlots } from './TimeSlots.js';

export default {
  title: '9. 🧱 المكونات الذرية (UI Atoms & Components)/03_TimeSlots (الفترات الزمنية)',
  tags: ['autodocs'],
  render: (args) => createTimeSlots(args),
  argTypes: {
    selectedSlotId: { control: 'text' },
  },
};

export const DefaultMorning = {
  args: {
    selectedSlotId: 'slot_4',
  },
};

export const EveningSelected = {
  args: {
    selectedSlotId: 'slot_9',
  },
};

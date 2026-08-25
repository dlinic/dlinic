import { createDateStrip } from './DateStrip.js';

export default {
  title: '9. 🧱 المكونات الذرية (UI Atoms & Components)/02_DateStrip (شريط التواريخ)',
  tags: ['autodocs'],
  render: (args) => createDateStrip(args),
  argTypes: {
    selectedDate: { control: 'text' },
  },
};

export const Default = {
  args: {
    selectedDate: '2026-10-20',
  },
};

export const WeekendSelected = {
  args: {
    selectedDate: '2026-10-25',
  },
};

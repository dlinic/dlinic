import { createBookingSummary } from './BookingSummary.js';

export default {
  title: '9. 🧱 المكونات الذرية (UI Atoms & Components)/05_BookingSummary (ملخص الحجز)',
  tags: ['autodocs'],
  render: (args) => createBookingSummary(args),
  argTypes: {
    selectedDate: { control: 'text' },
    selectedTime: { control: 'text' },
    price: { control: 'text' },
    isLoading: { control: 'boolean' },
  },
};

export const Default = {
  args: {
    selectedDate: 'الثلاثاء 20 أكتوبر',
    selectedTime: '10:30 صباحاً',
    price: '450 ج.م',
    isLoading: false,
  },
};

export const LoadingState = {
  args: {
    selectedDate: 'الثلاثاء 20 أكتوبر',
    selectedTime: '10:30 صباحاً',
    price: '450 ج.م',
    isLoading: true,
  },
};

import { createBookingSuccessScreen } from './BookingSuccessScreen.js';

export default {
  title: '3. رحلة المريض الرئيسية والحجز والمتابعة (Patient App & Core Journey)/BookingSuccessScreen (تأكيد الحجز بنجاح)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createBookingSuccessScreen(args),
  argTypes: {
    bookingId: { control: 'text' },
    doctorName: { control: 'text' },
    statusText: { control: 'text' },
    totalAmount: { control: 'text' },
  },
};

export const DefaultPendingTicket = {
  args: {
    bookingId: '#BK-9482',
    doctorName: 'د. أحمد خليل',
    doctorTitle: 'استشاري أمراض القلب والأوعية الدموية',
    dateFormatted: 'الخميس، 19 أكتوبر 2026',
    timeFormatted: '04:30 مساءً',
    branchName: 'فرع المعادي (24 شارع النصر)',
    patientName: 'محمد عبد الله',
    statusText: 'قيد التأكيد (Pending)',
    totalAmount: '420 ج.م',
  },
};

export const ConfirmedTicket = {
  args: {
    bookingId: '#BK-9482',
    doctorName: 'د. أحمد خليل',
    doctorTitle: 'استشاري أمراض القلب والأوعية الدموية',
    dateFormatted: 'الخميس، 19 أكتوبر 2026',
    timeFormatted: '04:30 مساءً',
    branchName: 'فرع المعادي (24 شارع النصر)',
    patientName: 'محمد عبد الله',
    statusText: 'مؤكد رسمياً (Confirmed)',
    totalAmount: '420 ج.م',
  },
};

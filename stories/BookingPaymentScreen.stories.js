import { createBookingPaymentScreen } from './BookingPaymentScreen.js';

export default {
  title: '3. رحلة المريض الرئيسية والحجز والمتابعة (Patient App & Core Journey)/BookingPaymentScreen (سداد وحجز الكشف أونلاين)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createBookingPaymentScreen(args),
  argTypes: {
    doctorName: { control: 'text' },
    consultationFee: { control: 'number' },
    serviceFee: { control: 'number' },
    selectedPayment: {
      control: { type: 'select' },
      options: ['cash', 'electronic'],
    },
  },
};

export const PayAtClinic = {
  args: {
    doctorName: 'د. أحمد خليل',
    doctorSpecialty: 'استشاري أمراض القلب والأوعية الدموية',
    dateFormatted: 'الخميس 19 أكتوبر 2026',
    timeFormatted: '04:30 مساءً',
    branchName: 'الفرع الرئيسي - المعادي (شارع النصر)',
    patientName: 'محمد عبد الله',
    patientPhone: '01012345678',
    consultationFee: 400,
    serviceFee: 20,
    selectedPayment: 'cash',
  },
};

export const ElectronicPayment = {
  args: {
    doctorName: 'د. أحمد خليل',
    doctorSpecialty: 'استشاري أمراض القلب والأوعية الدموية',
    dateFormatted: 'الخميس 19 أكتوبر 2026',
    timeFormatted: '04:30 مساءً',
    branchName: 'الفرع الرئيسي - المعادي (شارع النصر)',
    patientName: 'محمد عبد الله',
    patientPhone: '01012345678',
    consultationFee: 400,
    serviceFee: 20,
    selectedPayment: 'electronic',
  },
};

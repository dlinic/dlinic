import { createPaymentMethodsScreen } from './PaymentMethodsScreen.js';

export default {
  title: '5. الملف الشخصي والإعدادات (Profile & Settings)/37_PaymentMethodsScreen (طرق الدفع والبطاقات والمحافظ)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createPaymentMethodsScreen(args),
};

export const DefaultPaymentMethods = {};

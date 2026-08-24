import { createPaymentMethodsScreen } from './PaymentMethodsScreen.js';

export default {
  title: '6. الحساب الشخصي وإعدادات المريض (Profile & Account Settings)/PaymentMethodsScreen (طرق الدفع والمحافظ الإلكترونية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createPaymentMethodsScreen(args),
};

export const DefaultPaymentMethods = {};

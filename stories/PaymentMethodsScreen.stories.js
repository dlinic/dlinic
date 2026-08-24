import { createPaymentMethodsScreen } from './PaymentMethodsScreen.js';

export default {
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createPaymentMethodsScreen(args),
};

export const DefaultPaymentMethods = {};

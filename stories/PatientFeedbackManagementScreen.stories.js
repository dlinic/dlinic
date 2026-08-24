import { createPatientFeedbackManagementScreen } from './PatientFeedbackManagementScreen.js';

export default {
  title: '7. بوابة الطاقم وتشغيل العيادة (Clinic Staff & Operations)/PatientFeedbackManagementScreen (صندوق ملاحظات ومقترحات المرضى)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createPatientFeedbackManagementScreen(),
};

export const DefaultFeedbackManagement = {};

import { createPatientFeedbackSuggestionsScreen } from './PatientFeedbackSuggestionsScreen.js';

export default {
  title: '4. الرعاية الطبية والاستشارات (Clinical Care & Telehealth)/36_PatientFeedbackSuggestionsScreen (ملاحظات ومقترحات المريض على الخدمة)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createPatientFeedbackSuggestionsScreen(),
};

export const DefaultFeedback = {};

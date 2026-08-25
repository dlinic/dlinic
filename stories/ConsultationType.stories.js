import { createConsultationType } from './ConsultationType.js';

export default {
  title: '9. 🧱 المكونات الذرية (UI Atoms & Components)/04_ConsultationType (نوع الاستشارة)',
  tags: ['autodocs'],
  render: (args) => createConsultationType(args),
  argTypes: {
    selectedType: {
      control: { type: 'select' },
      options: ['in_clinic', 'video_call'],
    },
  },
};

export const InClinicSelected = {
  args: {
    selectedType: 'in_clinic',
  },
};

export const VideoCallSelected = {
  args: {
    selectedType: 'video_call',
  },
};

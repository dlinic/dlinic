import { createConsultationType } from './ConsultationType.js';

export default {
  title: '8. المكونات الذرية (UI Components)/ConsultationType',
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

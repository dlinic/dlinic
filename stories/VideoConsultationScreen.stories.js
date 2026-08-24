import { createVideoConsultationScreen } from './VideoConsultationScreen.js';

export default {
  title: '5. الخدمات التفاعلية والتطبيب عن بُعد (Telehealth & Interactive Services)/VideoConsultationScreen (مكالمة الاستشارة المرئية)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createVideoConsultationScreen(args),
  argTypes: {
    doctorName: { control: 'text' },
    callDuration: { control: 'text' },
    isMuted: { control: 'boolean' },
    isVideoOff: { control: 'boolean' },
  },
};

export const ActiveCall = {
  args: {
    doctorName: 'د. أحمد خليل',
    specialty: 'استشاري أمراض القلب والأوعية الدموية',
    callDuration: '14:25',
    isMuted: false,
    isVideoOff: false,
  },
};

export const AudioMuted = {
  args: {
    doctorName: 'د. أحمد خليل',
    specialty: 'استشاري أمراض القلب والأوعية الدموية',
    callDuration: '18:40',
    isMuted: true,
    isVideoOff: false,
  },
};

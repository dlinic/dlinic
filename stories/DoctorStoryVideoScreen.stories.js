import { createDoctorStoryVideoScreen } from './DoctorStoryVideoScreen.js';

export default {
  title: '2. 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)/05_DoctorStoryVideoScreen (استوري وفيديوهات الطبيب)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createDoctorStoryVideoScreen(args),
  argTypes: {
    doctorName: { control: 'text' },
    videoTitle: { control: 'text' },
  },
};

export const DefaultStory = {
  args: {
    doctorName: 'د. أحمد خليل',
    doctorTitle: 'استشاري أمراض القلب والأوعية الدموية',
    videoTitle: '3 أخطاء شائعة جداً عند قياس ضغط الدم بالمنزل 🩺',
  },
};

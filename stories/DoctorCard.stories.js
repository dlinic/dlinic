import { createDoctorCard } from './DoctorCard.js';

export default {
  title: '9. 🧱 المكونات الذرية (UI Atoms & Components)/01_DoctorCard (كارت الطبيب)',
  tags: ['autodocs'],
  render: (args) => createDoctorCard(args),
  argTypes: {
    doctorName: { control: 'text' },
    title: { control: 'text' },
    rating: { control: 'text' },
    experienceYears: { control: 'text' },
    consultationFee: { control: 'text' },
    duration: { control: 'text' },
  },
};

export const Default = {
  args: {
    doctorName: 'د. أحمد خليل',
    title: 'استشاري أمراض القلب والأوعية الدموية - القصر العيني',
    rating: '4.9',
    reviewsCount: '142',
    experienceYears: '15',
    consultationFee: '450 ج.م',
    duration: '30 دقيقة',
  },
};

export const SpecialistPediatrics = {
  args: {
    doctorName: 'د. سارة المنشاوي',
    title: 'استشاري طب الأطفال وحديثي الولادة',
    rating: '4.8',
    reviewsCount: '98',
    experienceYears: '12',
    consultationFee: '400 ج.م',
    duration: '20 دقيقة',
  },
};

import { createDoctorProfileBranchesScreen } from './DoctorProfileBranchesScreen.js';

export default {
  title: '5. الخدمات التفاعلية والتطبيب عن بُعد (Telehealth & Interactive Services)/DoctorProfileBranchesScreen (بروفايل الطبيب والفروع)',
    undefined,
    tags: ['autodocs'],
    parameters: {
        layout: 'centered',
    },
    render: (args) => createDoctorProfileBranchesScreen(args),
    argTypes: {
        doctorName: { control: 'text', description: 'اسم الطبيب' },
        doctorTitle: { control: 'text', description: 'المسمى الوظيفي والتخصص' },
        rating: { control: 'text', description: 'التقييم' },
        reviewsCount: { control: 'text', description: 'عدد التقييمات' },
        bio: { control: 'text', description: 'النبذة الطبية' },
    }
};

export const Default = {
    args: {
        doctorName: 'د. أحمد',
        doctorTitle: 'استشاري أمراض القلب والأوعية الدموية',
        doctorAvatar: 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
        rating: '4.9',
        reviewsCount: '120+ تقييم',
        bio: 'د. أحمد استشاري رائد في أمراض القلب والأوعية الدموية بخبرة تزيد عن 15 عاماً. متخصص في التشخيص المبكر وعلاج أمراض الشرايين التاجية وضعف عضلة القلب. حاصل على البورد الأمريكي وزمالة متقدمة من كبرى المستشفيات العالمية، ويسعى دائماً لتقديم رعاية طبية متكاملة تعتمد على أحدث التقنيات لضمان صحة وسلامة مرضاه.'
    }
};

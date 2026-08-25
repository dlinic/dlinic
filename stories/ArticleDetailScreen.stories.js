import { createArticleDetailScreen } from './ArticleDetailScreen.js';

export default {
  title: '4. 💬 الاستشارات والتطبيب عن بُعد (Telehealth & Chat)/06_ArticleDetailScreen (تفاصيل المقال الطبي)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createArticleDetailScreen(args),
  argTypes: {
    title: { control: 'text' },
    doctorName: { control: 'text' },
  },
};

export const DefaultArticle = {
  args: {
    title: 'العلامات المبكرة لقصور الشرايين التاجية وكيفية الوقاية',
    doctorName: 'د. أحمد خليل',
  },
};

import { createArticleDetailScreen } from './ArticleDetailScreen.js';

export default {
  title: '2. الاستكشاف والرئيسية (Home & Discovery)/16_ArticleDetailScreen (قراءة المقال الطبي)',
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

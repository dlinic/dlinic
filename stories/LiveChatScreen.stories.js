import { createLiveChatScreen } from './LiveChatScreen.js';

export default {
  title: '5. الخدمات التفاعلية والتطبيب عن بُعد (Telehealth & Interactive Services)/LiveChatScreen (المحادثة الفورية مع العيادة)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createLiveChatScreen(args),
  argTypes: {
    clinicName: { control: 'text' },
    responseTime: { control: 'text' },
    contextNotice: { control: 'text' },
  },
};

export const DefaultChat = {
  args: {
    clinicName: 'سكرتارية عيادة د. أحمد',
    responseTime: 'متصل الآن • متوسط الرد 5 دقائق',
    contextNotice: 'محادثة خاصة بموعدك يوم الخميس 19 أكتوبر - فرع المعادي',
  },
};

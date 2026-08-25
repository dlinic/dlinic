import { createMedicineReminderAlarmScreen } from './MedicineReminderAlarmScreen.js';

export default {
  title: '4. السجلات والروشتات والمتابعة الطبية (Medical Records & Prescriptions)/MedicineReminderAlarmScreen (منبه وجدول جرعات الدواء)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createMedicineReminderAlarmScreen(),
};

export const DefaultReminder = {};

import { createMedicineReminderAlarmScreen } from './MedicineReminderAlarmScreen.js';

export default {
  title: '3. 🩺 السجلات والروشتات والمتابعة الطبية (Medical Records)/05_MedicineReminderAlarmScreen (منبه وجدول جرعات الدواء)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createMedicineReminderAlarmScreen(),
};

export const DefaultReminder = {};

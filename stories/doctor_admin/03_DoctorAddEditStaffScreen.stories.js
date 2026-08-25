import { createDoctorAddEditStaffScreen } from './DoctorAddEditStaffScreen.js';

export default {
  title: '8. 👨‍⚕️ لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Portal)/03_DoctorAddEditStaffScreen (إضافة وتعديل موظف وتحديد الصلاحيات)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createDoctorAddEditStaffScreen(args),
};

export const NewStaffForm = {
  args: {
    isEdit: false,
    staffName: '',
    phone: '',
    email: '',
    staffType: 'secretary',
  },
};

export const EditStaffForm = {
  args: {
    isEdit: true,
    staffName: 'نورهان علي حسن',
    phone: '01098765432',
    email: 'nourhan@myclinic.com',
    staffType: 'secretary',
  },
};

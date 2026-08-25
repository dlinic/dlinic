import { createDoctorAdminAuditLogScreen } from './DoctorAdminAuditLogScreen.js';

export default {
  title: '8. 👨‍⚕️ لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Portal)/13_DoctorAdminAuditLogScreen (سجل حركات ونشاط موظفي العيادة والأمان)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createDoctorAdminAuditLogScreen(),
};

export const DefaultAuditLog = {};

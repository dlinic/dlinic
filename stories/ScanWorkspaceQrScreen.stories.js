import { createScanWorkspaceQrScreen } from './ScanWorkspaceQrScreen.js';

export default {
  title: '7. عيادات Workspace المشتركة (Multi-Clinic System)/53_ScanWorkspaceQrScreen (مسح كود الـ QR لإضافة عيادة جديدة)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createScanWorkspaceQrScreen(),
};

export const DefaultScanQr = {};

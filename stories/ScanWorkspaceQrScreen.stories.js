import { createScanWorkspaceQrScreen } from './ScanWorkspaceQrScreen.js';

export default {
  title: '2. بوابة اختيار الطبيب والعيادات المشتركة (Doctor Gateway & Workspaces)/ScanWorkspaceQrScreen (مسح QR كود الطبيب)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createScanWorkspaceQrScreen(),
};

export const DefaultScanQr = {};

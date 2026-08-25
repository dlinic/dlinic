import { createScanWorkspaceQrScreen } from './ScanWorkspaceQrScreen.js';

export default {
  title: '1. 🏥 الترحيب والتهيئة واختيار العيادة (Onboarding & Setup)/03_ScanWorkspaceQrScreen (مسح QR كود الطبيب والعيادة)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: () => createScanWorkspaceQrScreen(),
};

export const DefaultScanQr = {};

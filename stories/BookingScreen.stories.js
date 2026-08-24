import { createBookingScreen } from './BookingScreen.js';

export default {
  title: '3. رحلة المريض الرئيسية والحجز والمتابعة (Patient App & Core Journey)/BookingScreen (حجز كشف وموعد بالعيادة)',
  undefined,
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = createBookingScreen(args);

    // إضافة التفاعلية المباشرة داخل Storybook (Interactive Events)
    setTimeout(() => {
        // تفاعل اختيار اليوم
        const dateButtons = wrapper.querySelectorAll('#date-strip-container button');
        dateButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                dateButtons.forEach(b => {
                    b.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-lg', 'shadow-clinic-primary/25', 'scale-[1.03]', 'font-bold');
                    b.classList.add('bg-clinic-card', 'border-clinic-border', 'text-clinic-text');
                });
                btn.classList.remove('bg-clinic-card', 'border-clinic-border', 'text-clinic-text');
                btn.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-lg', 'shadow-clinic-primary/25', 'scale-[1.03]', 'font-bold');
            });
        });

        // تفاعل اختيار الموعد (Time Slot)
        const slotButtons = wrapper.querySelectorAll('button[data-slot-id]');
        slotButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                slotButtons.forEach(b => {
                    b.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-md', 'shadow-clinic-primary/20', 'scale-[1.02]');
                    b.classList.add('bg-clinic-card', 'border-clinic-border', 'text-clinic-text');
                    const icon = b.querySelector('.material-symbols-outlined');
                    if (icon) {
                        icon.classList.remove('text-white');
                        icon.classList.add('text-clinic-muted');
                    }
                });
                btn.classList.remove('bg-clinic-card', 'border-clinic-border', 'text-clinic-text');
                btn.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-md', 'shadow-clinic-primary/20', 'scale-[1.02]');
                const icon = btn.querySelector('.material-symbols-outlined');
                if (icon) {
                    icon.classList.remove('text-clinic-muted');
                    icon.classList.add('text-white');
                }
            });
        });

        // تفاعل زر الحجز
        const confirmBtn = wrapper.querySelector('#confirm-booking-btn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                confirmBtn.innerHTML = `
                    <span class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span>جاري تأكيد حجز الموعد...</span>
                `;
                confirmBtn.disabled = true;
                setTimeout(() => {
                    confirmBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        <span>تم تأكيد الحجز بنجاح!</span>
                    `;
                    confirmBtn.classList.remove('bg-clinic-primary');
                    confirmBtn.classList.add('bg-clinic-success');
                }, 1200);
            });
        }
    }, 50);

    return wrapper;
  },
  argTypes: {
    doctorName: { control: 'text' },
    selectedType: {
      control: { type: 'select' },
      options: ['in_clinic', 'video_call'],
    },
    selectedDate: { control: 'text' },
    selectedSlotId: { control: 'text' },
    selectedTime: { control: 'text' },
    price: { control: 'text' },
    isLoading: { control: 'boolean' },
  },
};

export const InClinicBooking = {
  args: {
    doctorName: 'د. أحمد خليل',
    selectedType: 'in_clinic',
    selectedDate: '2026-10-20',
    selectedSlotId: 'slot_4',
    selectedTime: '10:30 صباحاً',
    price: '450 ج.م',
    isLoading: false,
  },
};

export const TelehealthVideoBooking = {
  args: {
    doctorName: 'د. أحمد خليل',
    selectedType: 'video_call',
    selectedDate: '2026-10-20',
    selectedSlotId: 'slot_9',
    selectedTime: '06:00 مساءً',
    price: '350 ج.م',
    isLoading: false,
  },
};

export const LoadingConfirmation = {
  args: {
    doctorName: 'د. أحمد خليل',
    selectedType: 'in_clinic',
    selectedDate: '2026-10-20',
    selectedSlotId: 'slot_4',
    selectedTime: '10:30 صباحاً',
    price: '450 ج.م',
    isLoading: true,
  },
};

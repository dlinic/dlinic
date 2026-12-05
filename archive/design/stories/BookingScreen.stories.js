import { createBookingScreen } from './BookingScreen.js';

export default {
  title: '2. 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)/06_BookingScreen (حجز كشف وموعد بالعيادة)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = createBookingScreen(args);

    // إضافة التفاعلية المباشرة داخل Storybook (Interactive Events)
    setTimeout(() => {
        // 1. تفاعل اختيار نوع الكشف (حضوري / فيديو)
        const typeButtons = wrapper.querySelectorAll('button[data-type-id]');
        const priceDisplay = wrapper.querySelector('#confirm-booking-btn')?.closest('div')?.querySelector('.text-base.font-black');
        typeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const isVideo = btn.getAttribute('data-type-id') === 'video_call';
                typeButtons.forEach(b => {
                    b.classList.remove('bg-clinic-primary-soft/60', 'border-2', 'border-clinic-primary', 'shadow-xs');
                    b.classList.add('bg-clinic-card', 'border-clinic-border');
                    const iconBox = b.querySelector('.w-9.h-9');
                    if (iconBox) {
                        iconBox.className = 'w-9 h-9 rounded-xl flex items-center justify-center mb-3 border bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20';
                    }
                    const badge = b.querySelector('span[class*="absolute"]');
                    if (badge) {
                        badge.className = 'absolute top-2.5 left-2.5 text-[9px] font-black px-2 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60';
                    }
                });

                btn.classList.remove('bg-clinic-card', 'border-clinic-border');
                btn.classList.add('bg-clinic-primary-soft/60', 'border-2', 'border-clinic-primary', 'shadow-xs');
                const activeIconBox = btn.querySelector('.w-9.h-9');
                if (activeIconBox) {
                    activeIconBox.className = 'w-9 h-9 rounded-xl flex items-center justify-center mb-3 border bg-clinic-primary text-white border-clinic-primary shadow-2xs';
                }
                const activeBadge = btn.querySelector('span[class*="absolute"]');
                if (activeBadge) {
                    activeBadge.className = 'absolute top-2.5 left-2.5 text-[9px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary text-white shadow-2xs';
                }

                if (priceDisplay) {
                    priceDisplay.textContent = isVideo ? '350 ج.م' : '450 ج.م';
                }
            });
        });

        // 2. تفاعل اختيار اليوم
        const dateButtons = wrapper.querySelectorAll('#date-strip-container button');
        const selectedDateText = wrapper.querySelector('#confirm-booking-btn')?.closest('div')?.querySelector('.flex.items-center.gap-1\\.5.text-xs span:nth-child(2)');
        dateButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                dateButtons.forEach(b => {
                    b.classList.remove('bg-gradient-to-b', 'from-clinic-primary', 'to-clinic-primary-hover', 'text-white', 'border-clinic-primary', 'shadow-xs', 'font-bold');
                    b.classList.add('bg-clinic-card', 'border-clinic-border', 'text-clinic-text', 'shadow-2xs');
                    const name = b.querySelector('span:first-child');
                    const num = b.querySelector('span:nth-child(2)');
                    const dot = b.querySelector('span:last-child');
                    if (name) name.className = 'text-[10px] font-bold text-clinic-muted';
                    if (num) num.className = 'text-base font-black text-clinic-text font-mono';
                    if (dot) dot.className = 'w-1.5 h-1.5 mt-0.5';
                });

                btn.classList.remove('bg-clinic-card', 'border-clinic-border', 'text-clinic-text', 'shadow-2xs');
                btn.classList.add('bg-gradient-to-b', 'from-clinic-primary', 'to-clinic-primary-hover', 'text-white', 'border-clinic-primary', 'shadow-xs', 'font-bold');
                const name = btn.querySelector('span:first-child');
                const num = btn.querySelector('span:nth-child(2)');
                const dot = btn.querySelector('span:last-child');
                if (name) name.className = 'text-[10px] font-bold text-white/90';
                if (num) num.className = 'text-base font-black text-white font-mono';
                if (dot) dot.className = 'w-1.5 h-1.5 rounded-full bg-white mt-0.5';

                if (selectedDateText && name && num) {
                    selectedDateText.textContent = `${name.textContent} ${num.textContent} أكتوبر`;
                }
            });
        });

        // 3. تفاعل اختيار الموعد (Time Slot)
        const slotButtons = wrapper.querySelectorAll('button[data-slot-id]');
        const selectedTimeText = wrapper.querySelector('#confirm-booking-btn')?.closest('div')?.querySelector('.flex.items-center.gap-1\\.5.text-xs span:last-child');
        slotButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                slotButtons.forEach(b => {
                    b.classList.remove('bg-gradient-to-r', 'from-clinic-primary', 'to-clinic-primary-hover', 'text-white', 'border-clinic-primary', 'shadow-xs');
                    b.classList.add('bg-clinic-card', 'border-clinic-border', 'text-clinic-text', 'shadow-2xs');
                    const icon = b.querySelector('.material-symbols-outlined');
                    if (icon) {
                        icon.classList.remove('text-white');
                        icon.classList.add('text-clinic-muted');
                    }
                });

                btn.classList.remove('bg-clinic-card', 'border-clinic-border', 'text-clinic-text', 'shadow-2xs');
                btn.classList.add('bg-gradient-to-r', 'from-clinic-primary', 'to-clinic-primary-hover', 'text-white', 'border-clinic-primary', 'shadow-xs');
                const icon = btn.querySelector('.material-symbols-outlined');
                if (icon) {
                    icon.classList.remove('text-clinic-muted');
                    icon.classList.add('text-white');
                }

                if (selectedTimeText) {
                    selectedTimeText.textContent = btn.getAttribute('data-time') || '';
                }
            });
        });

        // 4. تفاعل زر الحجز
        const confirmBtn = wrapper.querySelector('#confirm-booking-btn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                confirmBtn.innerHTML = `
                    <span class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span>جاري تأكيد حجز الموعد...</span>
                `;
                confirmBtn.disabled = true;
                setTimeout(() => {
                    confirmBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        <span>تم تأكيد الحجز بنجاح!</span>
                    `;
                    confirmBtn.classList.remove('from-clinic-primary', 'to-clinic-primary-hover');
                    confirmBtn.classList.add('from-clinic-success', 'to-emerald-600');
                }, 1000);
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

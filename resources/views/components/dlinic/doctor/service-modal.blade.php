<!-- Service Details Modal (Dlinic Bottom Sheet) -->
<div id="dlinic-service-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="bg-clinic-card w-full max-w-lg rounded-t-[32px] p-6 space-y-4 shadow-2xl text-right transform translate-y-full transition-transform duration-300 border-t border-clinic-border">
        <div class="w-12 h-1.5 rounded-full bg-clinic-border mx-auto -mt-2 mb-2"></div>
        
        <div class="flex items-center justify-between">
            <h3 id="modal-service-title" class="text-base font-black text-clinic-text">تفاصيل الخدمة الطبية</h3>
            <button type="button" data-on-click="closeDlinicServiceModal()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle flex items-center justify-center text-clinic-muted hover:text-clinic-text">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <p id="modal-service-desc" class="text-xs text-clinic-muted leading-relaxed">
            وصف الخدمة والإجراءات المتبعة أثناء الفحص.
        </p>

        <div class="p-3.5 rounded-2xl bg-clinic-primary-soft border border-clinic-primary/20 flex items-center justify-between">
            <span class="text-xs font-bold text-clinic-text">تكلفة الخدمة:</span>
            <span id="modal-service-price" class="text-base font-black text-clinic-primary font-mono">500 ج.م</span>
        </div>

        <a id="modal-service-book-btn" href="/mobile/booking" class="w-full py-3.5 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20">
            <span class="material-symbols-outlined text-[18px]">calendar_month</span>
            <span>متابعة حجز هذه الخدمة</span>
        </a>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    function openDlinicServiceModal(title, desc, price, bookUrl) {
        document.getElementById('modal-service-title').innerText = title;
        document.getElementById('modal-service-desc').innerText = desc;
        document.getElementById('modal-service-price').innerText = price;
        document.getElementById('modal-service-book-btn').href = bookUrl || '/dlinic/booking';
        
        const modal = document.getElementById('dlinic-service-modal');
        const sheet = modal.firstElementChild;
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            sheet.classList.remove('translate-y-full');
        }, 10);
    }

    function closeDlinicServiceModal() {
        const modal = document.getElementById('dlinic-service-modal');
        const sheet = modal.firstElementChild;
        modal.classList.add('opacity-0');
        sheet.classList.add('translate-y-full');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }
</script>

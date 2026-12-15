<!-- Branch GPS Map Modal (Dlinic Bottom Sheet) -->
<div id="dlinic-branch-map-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="bg-clinic-card w-full max-w-lg rounded-t-[32px] p-6 space-y-4 shadow-2xl text-right transform translate-y-full transition-transform duration-300 border-t border-clinic-border">
        <div class="w-12 h-1.5 rounded-full bg-clinic-border mx-auto -mt-2 mb-2"></div>
        
        <div class="flex items-center justify-between">
            <h3 id="modal-branch-title" class="text-base font-black text-clinic-text">موقع الفرع على الخريطة GPS</h3>
            <button type="button" data-on-click="closeBranchMapModal()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle flex items-center justify-center text-clinic-muted hover:text-clinic-text">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <p id="modal-branch-address" class="text-xs text-clinic-muted leading-relaxed">
            أبراج النيل، شارع النصر، المعادي، القاهرة
        </p>

        <!-- Map Mockup Preview -->
        <div class="w-full h-44 rounded-2xl bg-clinic-bg-subtle border border-clinic-border overflow-hidden relative flex items-center justify-center">
            <div class="absolute inset-0 bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:16px_16px] opacity-70"></div>
            <div class="relative z-10 flex flex-col items-center gap-1.5">
                <div class="w-10 h-10 rounded-full bg-clinic-primary text-white flex items-center justify-center shadow-lg animate-bounce">
                    <span class="material-symbols-outlined text-[20px]">location_on</span>
                </div>
                <span id="modal-map-pin-name" class="px-3 py-1 rounded-full bg-clinic-card/95 backdrop-blur-md shadow-xs text-clinic-text text-[11px] font-black border border-clinic-border">
                    مجمع الأمل الطبي للأطفال
                </span>
            </div>
        </div>

        <!-- External Map Button -->
        <a id="modal-external-map-btn" 
           href="https://maps.google.com" 
           target="_blank" 
           class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20">
            <span class="material-symbols-outlined text-[18px]">directions</span>
            <span>فتح الاتجاهات في Google Maps</span>
        </a>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    function openBranchMapModal(branchKey) {
        const titleEl = document.getElementById('modal-branch-title');
        const addrEl = document.getElementById('modal-branch-address');
        const pinEl = document.getElementById('modal-map-pin-name');
        const extBtn = document.getElementById('modal-external-map-btn');

        if (branchKey === 'tagamoa') {
            titleEl.innerText = 'فرع التجمع الخامس';
            addrEl.innerText = 'ميديكال بارك بريميير، شارع التسعين الشمالي، التجمع الخامس';
            pinEl.innerText = 'مجمع الأمل الطبي للأطفال - التجمع';
            extBtn.href = 'https://maps.google.com/?q=New+Cairo+Medical+Park';
        } else {
            titleEl.innerText = 'فرع المعادي (الرئيسي)';
            addrEl.innerText = 'أبراج النيل، شارع النصر، المعادي، القاهرة';
            pinEl.innerText = 'مجمع الأمل الطبي للأطفال - المعادي';
            extBtn.href = 'https://maps.google.com/?q=Maadi+Cairo';
        }

        const modal = document.getElementById('dlinic-branch-map-modal');
        const sheet = modal.firstElementChild;
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            sheet.classList.remove('translate-y-full');
        }, 10);
    }

    function closeBranchMapModal() {
        const modal = document.getElementById('dlinic-branch-map-modal');
        const sheet = modal.firstElementChild;
        modal.classList.add('opacity-0');
        sheet.classList.add('translate-y-full');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }
</script>

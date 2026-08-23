/**
 * 📖 ArticleDetailScreen Component for Storybook
 * شاشة قراءة وتفاصيل المقال الطبي والتثقيف الصحي (Screen 33)
 */
export const createArticleDetailScreen = ({
    title = 'العلامات المبكرة لقصور الشرايين التاجية وكيفية الوقاية',
    readTime = 'قراءة 4 دقائق',
    date = '18 أكتوبر 2026',
    doctorName = 'د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والأوعية الدموية'
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-clinic-text font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Header Bar -->
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">مقال طبي معتمد</h1>
                    <p class="text-[10px] text-clinic-muted">${readTime}</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                <button type="button" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center hover:text-rose-500">
                    <span class="material-symbols-outlined text-[18px]">bookmark</span>
                </button>
                <button type="button" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center hover:text-clinic-primary">
                    <span class="material-symbols-outlined text-[18px]">share</span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Article Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- Hero Article Image -->
            <div class="relative h-48 w-full rounded-2xl overflow-hidden shadow-sm border border-clinic-border">
                <img src="https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=600&auto=format&fit=crop&q=80" alt="${title}" class="w-full h-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-transparent to-transparent"></div>
                <span class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full bg-clinic-primary text-white text-[10px] font-bold">
                    صحة الشرايين التاجية
                </span>
            </div>

            <!-- Article Title & Author Card -->
            <div class="space-y-3">
                <h2 class="text-base font-black text-clinic-text leading-snug">
                    ${title}
                </h2>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-sm flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=100&auto=format&fit=crop&q=80" alt="${doctorName}" class="w-10 h-10 rounded-xl object-cover border border-clinic-primary/20" />
                        <div class="text-right">
                            <div class="flex items-center gap-1">
                                <h4 class="text-xs font-bold text-clinic-text">بقلم: ${doctorName}</h4>
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary fill">verified</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted">${doctorTitle}</p>
                        </div>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-mono">${date}</span>
                </div>
            </div>

            <!-- Article Paragraphs -->
            <div class="space-y-3 text-xs text-clinic-text leading-relaxed font-normal">
                <p>
                    تُعد أمراض الشرايين التاجية من أكثر مشكلات القلب شيوعاً، وتحدث عندما تضيق الأوعية الدموية الرئيسية التي تغذي عضلة القلب نتيجة تراكم ترسبات الكوليسترول (اللويحات).
                </p>

                <!-- Key Highlights Callout -->
                <div class="bg-clinic-primary-soft border border-clinic-primary/20 rounded-2xl p-3.5 space-y-1.5">
                    <h4 class="text-xs font-bold text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">health_and_safety</span>
                        أبرز الأعراض التي تستوجب الفحص الفوري:
                    </h4>
                    <ul class="text-[11px] text-clinic-text space-y-1 list-disc list-inside">
                        <li>الشعور بضغط أو ثقل في منتصف الصدر يمتد للكتف الأيسر أو الفك.</li>
                        <li>ضيق تنفس غير مبرر عند بذل مجهود بدني بسيط كصعود الدرج.</li>
                        <li>تعرق بارد مفاجئ وشعور بالدوار أو الإرهاق الشديد.</li>
                    </ul>
                </div>

                <p>
                    <strong>نصيحة الطبيب:</strong> يُنصح بإجراء فحص دوري لرسم القلب والموجات الصوتية (الإيكو) مرة كل عام لمن هم فوق سن الأربعين، خاصة إذا كان هناك تاريخ وراثي أو إصابة بارتفاع ضغط الدم والسكر.
                </p>
            </div>

        </div>

        <!-- 🔹 Sticky Consultation CTA -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="booking" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[18px]">calendar_add_on</span>
                <span>حجز كشف واستشارة مع ${doctorName}</span>
            </button>
        </div>

    </div>
    `;
};

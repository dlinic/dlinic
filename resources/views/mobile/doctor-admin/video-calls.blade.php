<x-mobile.layout :activeTab="'home'">
    <x-slot:title>مكالمات الفيديو - لوحة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/doctor-admin/dashboard"
            title="مكالمات الفيديو"
            subtitle="الكشوفات الأونلاين المؤكدة"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="bg-sky-600 text-white rounded-3xl p-4 shadow-xs space-y-2">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h1 class="text-sm font-black">جاهز لاستقبال الكشف؟</h1>
                        <p class="text-[10px] text-white/80 font-bold mt-1">ستظهر هنا المواعيد المؤكدة فقط، والدخول يمر عبر صلاحية الموعد.</p>
                    </div>
                    <span class="material-symbols-outlined text-3xl">video_call</span>
                </div>
            </div>

            <div id="video-calls-auth-warning" class="hidden bg-amber-500/10 border border-amber-500/20 text-amber-700 dark:text-amber-300 rounded-2xl p-3 text-xs font-bold">
                سجّل دخول الطبيب أولاً حتى يتم تحميل مكالمات اليوم.
            </div>
            <div id="video-calls-error" class="hidden bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 rounded-2xl p-3 text-xs font-bold"></div>

            <div class="flex items-center justify-between px-1">
                <h2 class="text-xs font-black text-clinic-text">مواعيد اليوم</h2>
                <button id="refresh-video-calls" type="button" class="text-[10px] font-black text-clinic-primary flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">refresh</span>
                    تحديث
                </button>
            </div>

            <div id="video-calls-loading" class="bg-clinic-card rounded-3xl border border-clinic-border p-5 text-center text-xs text-clinic-muted font-bold">
                جاري تحميل مكالمات اليوم...
            </div>
            <div id="video-calls-empty" class="hidden bg-clinic-card rounded-3xl border border-clinic-border p-6 text-center space-y-2">
                <span class="material-symbols-outlined text-4xl text-clinic-subtle">event_busy</span>
                <p class="text-xs font-black text-clinic-text">لا توجد مكالمات فيديو مؤكدة اليوم</p>
                <p class="text-[10px] text-clinic-muted font-bold">عند تأكيد موعد أونلاين سيظهر هنا زر بدء الكشف.</p>
            </div>
            <div id="video-calls-list" class="space-y-3"></div>
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const list = document.getElementById('video-calls-list');
                const loading = document.getElementById('video-calls-loading');
                const empty = document.getElementById('video-calls-empty');
                const warning = document.getElementById('video-calls-auth-warning');
                const error = document.getElementById('video-calls-error');
                const refresh = document.getElementById('refresh-video-calls');
                const token = () => localStorage.getItem('myclinic_auth_token') || localStorage.getItem('sanctum_token');
                const clinicId = () => localStorage.getItem('myclinic_clinic_id');
                const escapeHtml = (value) => String(value ?? '')
                    .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;').replaceAll("'", '&#039;');
                const formatTime = (time) => {
                    if (!time) return 'الوقت غير محدد';
                    const [hours, minutes] = String(time).split(':');
                    const hour = Number(hours);
                    return `${hour % 12 || 12}:${minutes || '00'} ${hour >= 12 ? 'م' : 'ص'}`;
                };

                const renderCalls = (calls) => {
                    list.innerHTML = calls.map((call) => {
                        const canJoin = call.call_status === 'confirmed' && call.call_url;
                        return `<article class="bg-clinic-card rounded-3xl border border-clinic-border p-4 shadow-2xs space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0"><h3 class="text-sm font-black text-clinic-text truncate">${escapeHtml(call.patient_name || 'المريض')}</h3>
                                <p class="text-[10px] text-clinic-muted font-bold mt-1">${escapeHtml(call.call_date || 'اليوم')} • ${escapeHtml(formatTime(call.start_time))}</p></div>
                                <span class="text-[10px] font-black px-2 py-1 rounded-full bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 whitespace-nowrap">${escapeHtml(call.call_status_label || 'مؤكد')}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[10px] text-clinic-muted font-bold"><span>النهاية: ${escapeHtml(formatTime(call.end_time))}</span><span class="font-mono">#${escapeHtml(call.appointment_id || call.id)}</span></div>
                            ${canJoin ? `<a href="${escapeHtml(call.call_url)}" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black py-3 rounded-2xl flex items-center justify-center gap-2"><span class="material-symbols-outlined text-[18px]">video_call</span>دخول الكشف</a>` : `<div class="w-full bg-clinic-bg-subtle text-clinic-muted text-xs font-black py-3 rounded-2xl text-center">المكالمة غير مفعلة بعد</div>`}
                        </article>`;
                    }).join('');
                    empty.classList.toggle('hidden', calls.length !== 0);
                };

                const loadCalls = async () => {
                    loading.classList.remove('hidden'); empty.classList.add('hidden'); error.classList.add('hidden'); list.innerHTML = '';
                    const accessToken = token();
                    if (!accessToken) {
                        loading.classList.add('hidden'); warning.classList.remove('hidden'); empty.classList.remove('hidden'); return;
                    }
                    warning.classList.add('hidden');
                    const headers = { Accept: 'application/json', Authorization: `Bearer ${accessToken}` };
                    if (clinicId()) headers['X-Clinic-ID'] = clinicId();
                    try {
                        const response = await fetch(`/api/v1/video-calls?call_status=confirmed&date=${new Date().toISOString().slice(0, 10)}`, { headers });
                        const payload = await response.json();
                        if (!response.ok) throw new Error(payload.message || 'تعذر تحميل مكالمات اليوم.');
                        renderCalls(Array.isArray(payload.data) ? payload.data : (payload.data?.data || []));
                    } catch (loadError) {
                        error.textContent = loadError.message || 'تعذر تحميل مكالمات اليوم.'; error.classList.remove('hidden');
                    } finally { loading.classList.add('hidden'); }
                };
                refresh?.addEventListener('click', loadCalls);
                loadCalls();
            })();
        </script>
    @endpush
</x-mobile.layout>

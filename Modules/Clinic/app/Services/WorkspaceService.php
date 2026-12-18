<?php

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use App\Support\QrCodeSvgGenerator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

/**
 * WorkspaceService
 * -----------------
 * مسؤولة عن كل منطق تطبيق "Dlinic" المشتركة (Workspace):
 * - توليد/إعادة توليد QR Code الخاص بعيادة من نوع Workspace.
 * - فكّ توكن الـ QR وإرجاع بيانات العيادة العامة (لشاشة "تأكيد الإضافة" في تطبيق المريض).
 * - البحث عن رقم جوال الطاقم عبر كل عيادات الـ Workspace فقط (وليس White-label،
 *   لأن تلك لها تطبيقها المستقل وGuard منفصل بالفعل - راجع 2.0).
 *
 * ملحوظة معمارية: لا يوجد أي تغيير في جدولي patients أو clinic_staff. العزل بين
 * العيادات لا يزال قائمًا بالكامل عبر عمود clinic_id في كل الجداول، تمامًا كما هو
 * الحال في نموذج White-label. الفرق الوحيد هنا هو طبقة التطبيق (كام Build) فقط.
 */
class WorkspaceService
{
    /**
     * توليد توكن QR جديد لعيادة (يُستخدم عند تحويل عيادة لنوع Workspace لأول مرة،
     * أو عند إعادة التوليد يدويًا من الأدمن لإبطال أي QR قديم مسرّب).
     */
    /**
     * Runs a staff/patient lookup in every clinic database and merges the rows. With one shared
     * database (the usual setup) this is the same single query as before; with a database per
     * clinic, the other clinics' accounts are found too.
     *
     * @param  callable(): \Illuminate\Support\Collection  $query
     */
    private function acrossClinicDatabases(callable $query): \Illuminate\Support\Collection
    {
        $merged = collect();
        foreach (app(\App\Services\Tenancy\TenantManager::class)->forEachDatabaseReadOnly(fn () => $query()) as $rows) {
            if ($rows instanceof \Illuminate\Support\Collection) {
                $merged = $merged->concat($rows->all());
            }
        }

        return $merged->values();
    }

    public function generateQrToken(Clinic $clinic): string
    {
        if ($clinic->app_type !== 'workspace') {
            throw ValidationException::withMessages([
                'app_type' => __('لا يمكن توليد QR إلا لعيادة من نوع Workspace.'),
            ]);
        }

        if ($clinic->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => __('لا يمكن توليد أو إعادة توليد QR/الكود القصير لعيادة غير نشطة.'),
            ]);
        }

        do {
            $token = Str::random(48);
        } while (Clinic::where('workspace_qr_token', $token)->exists());

        do {
            $shortCode = strtoupper(Str::random(6));
        } while (Clinic::where('workspace_short_code', $shortCode)->exists());

        $clinic->update([
            'workspace_qr_token' => $token,
            'workspace_short_code' => $shortCode,
        ]);

        return $token;
    }

    /**
     * إعادة توليد التوكن (Revoke) — أي QR مطبوع قديم يبقى غير صالح فورًا.
     */
    public function regenerateQrToken(Clinic $clinic): string
    {
        return $this->generateQrToken($clinic);
    }

    /**
     * بناء الرابط الكامل المشفّر داخل صورة الـ QR (Deep Link لتطبيق Dlinic).
     * Generates a self-contained SVG using the shared server-side QR renderer.
     */
    public function buildQrImageSvg(Clinic $clinic): string
    {
        if (! $clinic->workspace_qr_token || ! $clinic->workspace_short_code) {
            $this->generateQrToken($clinic);
            $clinic->refresh();
        }

        // The app is registered for dlinic:// links, and refuses links that carry a "token":
        // the QR carries the clinic's short code (the same code patients can type by hand).
        $deepLink = 'dlinic://join-workspace?code='.rawurlencode((string) $clinic->workspace_short_code);

        return QrCodeSvgGenerator::generate($deepLink, 300);
    }

    /**
     * فكّ توكن QR ممسوح أو الكود القصير المُدخل يدوياً من تطبيق المريض، وإرجاع بيانات العيادة العامة فقط.
     *
     * @throws ValidationException لو التوكن/الكود غير صحيح أو العيادة موقوفة
     */
    public function resolveQrToken(string $tokenOrCode): Clinic
    {
        $clinic = Clinic::where('workspace_qr_token', $tokenOrCode)->where('app_type', 'workspace')->first();
        if (! $clinic) {
            $matches = Clinic::matchingWorkspaceCode($tokenOrCode)->where('app_type', 'workspace')->limit(2)->get();
            $clinic = $matches->count() === 1 ? $matches->first() : null;
        }

        if (! $clinic) {
            throw ValidationException::withMessages([
                'token' => __('رمز QR أو الكود القصير غير صالح أو منتهي. تأكد من إدخال الكود الصحيح.'),
            ]);
        }

        if ($clinic->status !== 'active' || $clinic->isHiddenFromPatients()) {
            throw ValidationException::withMessages([
                'token' => __('هذه العيادة غير متاحة حالياً للانضمام.'),
            ]);
        }

        return $clinic;
    }

    /**
     * البحث عن رقم جوال موظف (دكتور/سكرتيرة/تمريض) عبر كل عيادات نوع Workspace فقط.
     * تُستخدم في شاشة دخول الطاقم من تطبيق "Dlinic" المشتركة (بديل الاعتماد على
     * App Config ثابت لعيادة واحدة كما في نموذج White-label).
     *
     * الحسابات الموقوفة (is_active = false) مستبعدة تمامًا من النتائج، حتى لا
     * يظهر للمستخدم حساب لن يقدر يسجّل دخول به أصلاً.
     *
     * @return \Illuminate\Support\Collection<int, ClinicStaff> قائمة الحسابات المطابقة
     *                                                          (غالبًا حساب واحد، ونادرًا أكثر من عيادة بنفس الرقم).
     */
    public function findStaffAcrossWorkspaces(string $phone): \Illuminate\Support\Collection
    {
        $staffMembers = $this->acrossClinicDatabases(fn () => ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('phone', $phone)
            ->where('is_active', true)
            ->get());

        if ($staffMembers->isEmpty()) {
            return collect();
        }

        $clinicIds = $staffMembers->pluck('clinic_id')->filter()->unique()->all();

        $clinics = Clinic::whereIn('id', $clinicIds)
            ->where('app_type', 'workspace')
            ->where(function ($q): void {
                $q->where('status', 'active')
                    ->orWhere('is_trial', true)
                    ->orWhere('awaiting_kyc_activation', true);
            })
            // An ended trial the system archived stays listed for its doctor, who can still subscribe.
            ->where(function ($q): void {
                $q->whereNull('archived_at')->orWhere('archive_reason', 'trial_expired');
            })
            ->select('id', 'name', 'name_en', 'logo', 'primary_color')
            ->get()
            ->keyBy('id');

        $validStaff = $staffMembers->filter(fn ($staff) => $clinics->has($staff->clinic_id));

        $validStaff->each(function ($staff) use ($clinics) {
            $staff->setRelation('clinic', $clinics->get($staff->clinic_id));
        });

        return $validStaff->values();
    }

    /**
     * جلب قائمة العيادات التابعة لنظام Workspace التي انضم إليها المريض عبر ملفه العام.
     * متوافقة 100% مع بيئة قواعد البيانات المتعددة (Multi-Database Tenancy).
     *
     * @return \Illuminate\Support\Collection<int, Patient>
     *
     * @throws ValidationException
     */
    public function getPatientWorkspaces($patient, ?int $currentClinicId = null): \Illuminate\Support\Collection
    {
        // 1. Staff / Doctor user
        if ($patient instanceof ClinicStaff || $patient instanceof \App\Models\ClinicStaff) {
            $staffRecords = $this->acrossClinicDatabases(fn () => ClinicStaff::withoutGlobalScopes()
                ->where('phone', $patient->phone)
                ->where('is_active', true)
                ->get());

            $clinicIds = $staffRecords->pluck('clinic_id')->filter()->unique()->all();
            if (empty($clinicIds)) {
                return collect();
            }

            $clinics = Clinic::whereIn('id', $clinicIds)
                ->where('status', 'active')
                ->select('id', 'name', 'name_en', 'doctor_name', 'doctor_name_en', 'logo', 'primary_color', 'status', 'app_type', 'specialty_id')
                ->with(['specialty:id,name,name_en', 'branches:id,clinic_id,name,name_en,address,address_en,phone'])
                ->get()
                ->keyBy('id');

            $cachedActiveClinicId = Cache::get("staff_active_clinic_{$patient->phone}");
            $activeClinicId = $currentClinicId ?: (int) ($cachedActiveClinicId ?: $patient->clinic_id);

            $validRecords = $staffRecords->filter(fn ($s) => $clinics->has($s->clinic_id));
            $validRecords->each(function ($item) use ($clinics, $activeClinicId) {
                $item->setRelation('clinic', $clinics->get($item->clinic_id));
                $item->is_current = ((int) $item->clinic_id === (int) $activeClinicId);
            });

            return $validRecords->values();
        }

        // 2. Local Patient without global profile
        if ($patient instanceof Patient && empty($patient->global_profile_id)) {
            $clinic = Clinic::whereKey($patient->clinic_id)
                ->where('status', 'active')
                ->visibleToPatients()
                ->select('id', 'name', 'name_en', 'doctor_name', 'doctor_name_en', 'logo', 'primary_color', 'status', 'app_type', 'specialty_id')
                ->with(['specialty:id,name,name_en', 'branches:id,clinic_id,name,name_en,address,address_en,phone'])
                ->first();

            if (! $clinic) {
                return collect();
            }

            $patient->setRelation('clinic', $clinic);
            $patient->is_current = true;

            return collect([$patient]);
        }

        // 3. Global Patient
        $globalProfileId = ($patient instanceof Patient) ? $patient->global_profile_id : ($patient->id ?? null);

        if (! $globalProfileId) {
            throw ValidationException::withMessages([
                'workspace' => __('هذا الحساب غير مرتبط بمنصة العيادات المشتركة (Workspace).'),
            ]);
        }

        // 1. Fetch patient records from the tenant database
        $patientRecords = $this->acrossClinicDatabases(fn () => Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('global_profile_id', $globalProfileId)
            ->get());

        $clinicIds = $patientRecords->pluck('clinic_id')->filter()->unique()->all();

        if (empty($clinicIds)) {
            return collect();
        }

        // 2. Fetch those clinics from the central platform database
        $clinics = Clinic::whereIn('id', $clinicIds)
            ->where('app_type', 'workspace')
            ->where('status', 'active')
            ->visibleToPatients()
            ->select('id', 'name', 'name_en', 'doctor_name', 'doctor_name_en', 'logo', 'primary_color', 'status', 'app_type', 'specialty_id')
            ->with(['specialty:id,name,name_en', 'branches:id,clinic_id,name,name_en,address,address_en,phone'])
            ->get()
            ->keyBy('id');

        // 3. Filter patient records to those with active workspace clinics and attach the relation
        $cachedActiveClinicId = Cache::get("patient_active_clinic_{$globalProfileId}");
        $activeClinicId = $currentClinicId ?: (int) ($cachedActiveClinicId ?: ($patient instanceof Patient ? $patient->clinic_id : 0));

        $validRecords = $patientRecords->filter(fn ($p) => $clinics->has($p->clinic_id));

        $validRecords->each(function ($item) use ($clinics, $activeClinicId) {
            $item->setRelation('clinic', $clinics->get($item->clinic_id));
            $item->is_current = ((int) $item->clinic_id === (int) $activeClinicId);
        });

        return $validRecords->values();
    }

    /**
     * التحقق من انضمام المريض لعيادة معينة في الـ Workspace والتبديل إليها،
     * مع تحديث صلاحيات الـ Sanctum Token الحالي ومزامنة التينانت.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function switchWorkspaceClinic($patient, int $targetClinicId, ?string $password = null): array
    {
        // 1. Staff / Doctor switch
        if ($patient instanceof ClinicStaff || $patient instanceof \App\Models\ClinicStaff) {
            $targetStaffRecord = $this->acrossClinicDatabases(fn () => ClinicStaff::withoutGlobalScopes()
                ->where('phone', $patient->phone)
                ->where('clinic_id', $targetClinicId)
                ->where('is_active', true)
                ->get())->first();

            if (! $targetStaffRecord) {
                throw ValidationException::withMessages([
                    'clinic_id' => __('أنت غير مسجل كطبيب أو موظف في هذه العيادة.'),
                ]);
            }

            // Another clinic's staff account with the same phone is not proof it is the same
            // person (any clinic can add a staff member with any phone): that account's own
            // password is required, and it must be usable (approved, no forced password change).
            if ((int) $targetStaffRecord->id !== (int) $patient->id) {
                if ($password === null || $password === ''
                    || empty($targetStaffRecord->password)
                    || ! \Illuminate\Support\Facades\Hash::check($password, (string) $targetStaffRecord->password)) {
                    throw ValidationException::withMessages([
                        'password' => __('أدخل كلمة مرور حسابك في العيادة الأخرى لتأكيد التبديل.'),
                    ]);
                }
            }
            if ((string) ($targetStaffRecord->kyc_status ?? 'approved') !== 'approved'
                || (bool) ($targetStaffRecord->must_change_password ?? false)) {
                throw ValidationException::withMessages([
                    'clinic_id' => __('حسابك في هذه العيادة غير مفعّل بعد. سجّل الدخول إليه مباشرة أولاً.'),
                ]);
            }

            $clinic = Clinic::find($targetClinicId);
            if (! $clinic || $clinic->status !== 'active') {
                throw ValidationException::withMessages([
                    'clinic_id' => __('هذه العيادة غير متاحة أو متوقفة حالياً.'),
                ]);
            }

            $currentToken = $patient->currentAccessToken();
            if ($currentToken) {
                // The token now belongs to the other clinic only: drop the old clinic's ability.
                $abilities = array_values(array_filter(
                    (array) ($currentToken->abilities ?? []),
                    fn ($ability) => ! is_string($ability) || ! str_starts_with($ability, 'clinic:')
                ));
                $abilities[] = "clinic:{$clinic->id}";
                $currentToken->abilities = $abilities;
                $currentToken->tokenable_type = $targetStaffRecord->getMorphClass();
                $currentToken->tokenable_id = $targetStaffRecord->id;
                $currentToken->save();
            }

            Cache::put("staff_active_clinic_{$patient->phone}", $clinic->id, now()->addDays(30));

            if (class_exists(\App\Services\Tenancy\TenantManager::class)) {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinic->id);
            }

            return [
                'success' => true,
                'message' => "تم التبديل إلى عيادة ({$clinic->name}) بنجاح.",
                'clinic' => [
                    'id' => $clinic->id,
                    'name' => method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name,
                    'doctor_name' => method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name,
                    'logo_url' => $clinic->logo_url ? asset($clinic->logo_url) : null,
                    'primary_color' => $clinic->primary_color,
                ],
                'staff' => [
                    'id' => $targetStaffRecord->id,
                    'name' => method_exists($targetStaffRecord, 'localized') ? $targetStaffRecord->localized('name') : $targetStaffRecord->name,
                    'clinic_id' => $clinic->id,
                ],
            ];
        }

        // 2. Local Patient switch
        if ($patient instanceof Patient && empty($patient->global_profile_id)) {
            if ((int) $patient->clinic_id !== $targetClinicId) {
                throw ValidationException::withMessages([
                    'clinic_id' => __('أنت غير منضم لهذه العيادة حالياً.'),
                ]);
            }

            $clinic = Clinic::find($targetClinicId);

            return [
                'success' => true,
                'message' => "أنت بالفعل في عيادة ({$clinic?->name}).",
                'clinic' => [
                    'id' => $clinic?->id,
                    'name' => $clinic ? (method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name) : null,
                    'doctor_name' => $clinic ? (method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name) : null,
                    'logo_url' => $clinic?->logo_url ? asset($clinic->logo_url) : null,
                    'primary_color' => $clinic?->primary_color,
                ],
                'patient' => [
                    'id' => $patient->id,
                    'name' => method_exists($patient, 'localized') ? $patient->localized('name') : $patient->name,
                    'clinic_id' => $patient->clinic_id,
                    'file_number' => (string) $patient->id,
                ],
            ];
        }

        // 3. Global Patient switch
        $globalProfileId = ($patient instanceof Patient) ? $patient->global_profile_id : ($patient->id ?? null);

        if (! $globalProfileId) {
            throw ValidationException::withMessages([
                'workspace' => __('هذا الحساب غير مرتبط بمنصة العيادات المشتركة (Workspace).'),
            ]);
        }

        $targetPatientRecord = $this->acrossClinicDatabases(fn () => Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('global_profile_id', $globalProfileId)
            ->where('clinic_id', $targetClinicId)
            ->get())->first();

        if (! $targetPatientRecord) {
            throw ValidationException::withMessages([
                'clinic_id' => __('أنت غير منضم لهذه العيادة حالياً. يرجى مسح رمز الـ QR أو إدخال كود العيادة أولاً.'),
            ]);
        }

        $clinic = Clinic::find($targetClinicId);
        if (! $clinic || $clinic->app_type !== 'workspace' || $clinic->status !== 'active') {
            throw ValidationException::withMessages([
                'clinic_id' => __('هذه العيادة غير متاحة أو متوقفة حالياً.'),
            ]);
        }

        // Add clinic ability to current active token if missing and switch tokenable_id to target clinic
        $currentToken = $patient->currentAccessToken();
        if ($currentToken) {
            // The token works for one clinic at a time: the previous clinic's ability is dropped,
            // like the staff switch above, so switching never piles up access to several clinics.
            $abilities = array_values(array_filter(
                (array) ($currentToken->abilities ?? []),
                fn ($ability) => ! is_string($ability) || ! str_starts_with($ability, 'clinic:')
            ));
            $abilities[] = "clinic:{$clinic->id}";
            $currentToken->abilities = $abilities;

            // Switch the active tokenable so future requests automatically resolve to this clinic's patient record
            $currentToken->tokenable_type = $targetPatientRecord->getMorphClass();
            $currentToken->tokenable_id = $targetPatientRecord->id;
            $currentToken->save();
        }

        // Cache the active clinic ID for this global profile
        Cache::put(
            "patient_active_clinic_{$globalProfileId}",
            $clinic->id,
            now()->addDays(30)
        );

        // Sync tenant context
        if (class_exists(\App\Services\Tenancy\TenantManager::class)) {
            app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinic->id);
        }

        return [
            'success' => true,
            'message' => "تم التبديل إلى عيادة ({$clinic->name}) بنجاح.",
            'clinic' => [
                'id' => $clinic->id,
                'name' => method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name,
                'doctor_name' => method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name,
                'logo_url' => $clinic->logo_url ? asset($clinic->logo_url) : null,
                'primary_color' => $clinic->primary_color,
            ],
            'patient' => [
                'id' => $targetPatientRecord->id,
                'name' => $targetPatientRecord->name,
                'clinic_id' => $clinic->id,
                'file_number' => (string) $targetPatientRecord->id,
            ],
        ];
    }

    /**
     * جلب بيانات العيادة/الطبيب الحالي النشط للمريض وسياق حسابه ومواعيده القادمة.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function getCurrentPatientWorkspace($patient, ?int $requestedClinicId = null): array
    {
        // 1. Staff / Doctor
        if ($patient instanceof ClinicStaff || $patient instanceof \App\Models\ClinicStaff) {
            $cachedActiveClinicId = Cache::get("staff_active_clinic_{$patient->phone}");
            $clinicId = $requestedClinicId ?: ($cachedActiveClinicId ?: $patient->clinic_id);

            // Never trust a caller-supplied clinic id the staff account does
            // not belong to: metadata of another clinic must stay unreachable.
            if ($requestedClinicId && (int) $requestedClinicId !== (int) $patient->clinic_id) {
                $belongsToRequestedClinic = ClinicStaff::withoutGlobalScopes()
                    ->where('phone', $patient->phone)
                    ->where('clinic_id', (int) $requestedClinicId)
                    ->exists();

                if (! $belongsToRequestedClinic) {
                    $clinicId = (int) $patient->clinic_id;
                }
            }

            $clinic = Clinic::with(['specialty', 'branches'])->find($clinicId);

            return [
                'clinic' => [
                    'id' => $clinic?->id,
                    'name' => $clinic ? (method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name) : null,
                    'doctor_name' => $clinic ? (method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name) : null,
                    'specialty' => $clinic?->specialty ? (method_exists($clinic->specialty, 'localized') ? $clinic->specialty->localized('name') : $clinic->specialty->name) : null,
                    'logo_url' => $clinic?->logo_url ? asset($clinic->logo_url) : null,
                    'primary_color' => $clinic?->primary_color,
                    'branches' => $clinic?->branches?->map(fn ($b) => [
                        'id' => $b->id,
                        'name' => method_exists($b, 'localized') ? $b->localized('name') : $b->name,
                        'address' => method_exists($b, 'localized') ? $b->localized('address') : $b->address,
                        'phone' => $b->phone,
                    ])->all() ?? [],
                ],
                'staff' => [
                    'id' => $patient->id,
                    'name' => method_exists($patient, 'localized') ? $patient->localized('name') : $patient->name,
                    'clinic_id' => $patient->clinic_id,
                ],
                'upcoming_appointments' => [],
            ];
        }

        // 2. Local Patient without global profile
        if ($patient instanceof Patient && empty($patient->global_profile_id)) {
            $clinic = Clinic::with(['specialty', 'branches'])->find($patient->clinic_id);

            return [
                'clinic' => [
                    'id' => $clinic?->id,
                    'name' => $clinic ? (method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name) : null,
                    'doctor_name' => $clinic ? (method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name) : null,
                    'specialty' => $clinic?->specialty ? (method_exists($clinic->specialty, 'localized') ? $clinic->specialty->localized('name') : $clinic->specialty->name) : null,
                    'logo_url' => $clinic?->logo_url ? asset($clinic->logo_url) : null,
                    'primary_color' => $clinic?->primary_color,
                    'branches' => $clinic?->branches?->map(fn ($b) => [
                        'id' => $b->id,
                        'name' => method_exists($b, 'localized') ? $b->localized('name') : $b->name,
                        'address' => method_exists($b, 'localized') ? $b->localized('address') : $b->address,
                        'phone' => $b->phone,
                    ])->all() ?? [],
                ],
                'patient' => [
                    'id' => $patient->id,
                    'name' => method_exists($patient, 'localized') ? $patient->localized('name') : $patient->name,
                    'clinic_id' => $patient->clinic_id,
                    'file_number' => (string) $patient->id,
                ],
                'upcoming_appointments' => [],
            ];
        }

        // 3. Global Patient
        $globalProfileId = ($patient instanceof Patient) ? $patient->global_profile_id : ($patient->id ?? null);

        if (! $globalProfileId) {
            throw ValidationException::withMessages([
                'workspace' => __('هذا الحساب غير مرتبط بمنصة العيادات المشتركة (Workspace).'),
            ]);
        }

        $patientRecords = $this->acrossClinicDatabases(fn () => Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('global_profile_id', $globalProfileId)
            ->get());

        if ($patientRecords->isEmpty()) {
            throw ValidationException::withMessages([
                'clinic' => __('المريض غير منضم لأي عيادة حالياً.'),
            ]);
        }

        // Determine target clinic:
        // If explicitly requested, the patient MUST belong to it — zero fallback to prevent cross-workspace data leakage.
        if ($requestedClinicId !== null) {
            $targetPatientRecord = $patientRecords->firstWhere('clinic_id', $requestedClinicId);

            if (! $targetPatientRecord) {
                throw ValidationException::withMessages([
                    'clinic_id' => __('أنت غير منضم لهذه العيادة أو أن العيادة غير صالحة لمساحة العمل الخاصة بك.'),
                ]);
            }

            $targetClinicId = $requestedClinicId;
        } else {
            // Implicit fallback ONLY when no explicit clinic_id was requested by caller
            $cachedActiveClinicId = Cache::get("patient_active_clinic_{$globalProfileId}");
            if ($cachedActiveClinicId && $patientRecords->contains('clinic_id', (int) $cachedActiveClinicId)) {
                $targetClinicId = (int) $cachedActiveClinicId;
                $targetPatientRecord = $patientRecords->firstWhere('clinic_id', $targetClinicId);
            } else {
                $targetPatientRecord = $patientRecords->first();
                $targetClinicId = (int) $targetPatientRecord->clinic_id;
            }
        }

        $hasBranchesTable = \App\Support\TableCheck::exists('branches');
        $withRelations = ['specialty:id,name,name_en'];
        if ($hasBranchesTable) {
            $withRelations[] = 'branches:id,clinic_id,name,name_en,address,address_en,phone';
        }

        $clinic = Clinic::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->with($withRelations)
            ->where('id', $targetClinicId)
            ->where('app_type', 'workspace')
            ->where('status', 'active')
            ->first();

        if (! $clinic) {
            throw ValidationException::withMessages([
                'clinic' => __('العيادة المطلوبة غير موجودة أو غير نشطة.'),
            ]);
        }

        // Upcoming appointment for this patient in this clinic
        $upcomingAppointment = null;
        try {
            if (\App\Support\TableCheck::exists('appointments')) {
                $upcomingAppointment = \Modules\Appointment\Models\Appointment::withoutGlobalScope(\App\Scopes\TenantScope::class)
                    ->where('clinic_id', $clinic->id)
                    ->where('patient_id', $targetPatientRecord->id)
                    ->where('appointment_date', '>=', \App\Support\DayValue::of(now()->toDateString()))
                    ->whereNotIn('status', ['cancelled', 'rejected', 'completed'])
                    ->orderBy('appointment_date')
                    ->orderBy('start_time');

                if ($hasBranchesTable) {
                    // Workspace routes resolve no tenant, so the eager load must skip
                    // TenantScope too; clinic_id keeps it inside this clinic.
                    $upcomingAppointment->with(['branch' => fn ($query) => $query
                        ->withoutGlobalScope(\App\Scopes\TenantScope::class)
                        ->where('clinic_id', $clinic->id)
                        ->select(['id', 'clinic_id', 'name', 'name_en'])]);
                }

                $upcomingAppointment = $upcomingAppointment->first();
            }
        } catch (\Throwable $e) {
            $upcomingAppointment = null;
        }

        $appointmentData = null;
        if ($upcomingAppointment) {
            $appointmentData = [
                'id' => $upcomingAppointment->id,
                'booking_code' => $upcomingAppointment->booking_code,
                'date' => $upcomingAppointment->appointment_date?->format('Y-m-d'),
                'start_time' => $upcomingAppointment->start_time,
                'status' => $upcomingAppointment->status,
                'branch_name' => $hasBranchesTable && $upcomingAppointment->branch
                    ? (method_exists($upcomingAppointment->branch, 'localized') ? $upcomingAppointment->branch->localized('name') : $upcomingAppointment->branch->name)
                    : null,
            ];
        }

        // Branches and schedules live in the clinic's tenant database, so make sure the
        // tenant connection points at this clinic before reading them.
        try {
            if (class_exists(\App\Services\Tenancy\TenantManager::class)) {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            }
        } catch (\Throwable $e) {
            // Single-database setups have no tenant to switch to.
        }

        // Resolve branches collection safely
        $branches = collect();
        try {
            $branches = \App\Models\Branch::query()
                ->where('clinic_id', $clinic->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->get(['id', 'clinic_id', 'name', 'name_en', 'address', 'address_en', 'phone']);
        } catch (\Throwable $e) {
            try {
                $branches = $hasBranchesTable ? ($clinic->branches ?? collect()) : collect();
            } catch (\Throwable $e) {
                $branches = collect();
            }
        }

        // Check real doctor/clinic availability today across branches
        // (an active schedule for today in a branch that is not closed today).
        $hasScheduleToday = false;
        try {
            $branchIds = $branches->pluck('id');
            if ($branchIds->isNotEmpty()) {
                $todayName = strtolower(now()->format('l'));
                $scheduledBranchIds = \Modules\Appointment\Models\Schedule::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->whereIn('branch_id', $branchIds)
                    ->where('day_of_week', $todayName)
                    ->where('is_active', true)
                    ->pluck('branch_id')
                    ->unique();

                if ($scheduledBranchIds->isNotEmpty()) {
                    $closedBranchIds = collect();
                    try {
                        $closedBranchIds = \Modules\Appointment\Models\ScheduleException::withoutGlobalScopes()
                            ->where('clinic_id', $clinic->id)
                            ->whereIn('branch_id', $scheduledBranchIds)
                            ->whereNull('clinic_staff_id')
                            ->where('date', \App\Support\DayValue::of(now()->toDateString()))
                            ->where('is_closed', true)
                            ->pluck('branch_id');
                    } catch (\Throwable $e) {
                        $closedBranchIds = collect();
                    }

                    $hasScheduleToday = $scheduledBranchIds->diff($closedBranchIds)->isNotEmpty();
                }
            }
        } catch (\Throwable $e) {
            $hasScheduleToday = false;
        }

        return [
            'clinic' => [
                'id' => $clinic->id,
                'name' => method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name,
                'doctor_name' => method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name,
                'doctor_phone' => $clinic->doctor_phone,
                'specialty' => $clinic->specialty ? (method_exists($clinic->specialty, 'localized') ? $clinic->specialty->localized('name') : $clinic->specialty->name) : null,
                'description' => method_exists($clinic, 'localized') ? $clinic->localized('description') : $clinic->description,
                'logo_url' => $clinic->logo_url ? asset($clinic->logo_url) : null,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color,
                'is_available_today' => $hasScheduleToday,
                'branches_count' => $branches->count(),
                'branches' => $branches->map(fn ($b) => [
                    'id' => $b->id,
                    'name' => method_exists($b, 'localized') ? $b->localized('name') : $b->name,
                    'address' => method_exists($b, 'localized') ? $b->localized('address') : $b->address,
                    'phone' => $b->phone,
                ]),
            ],
            'patient' => [
                'id' => $targetPatientRecord->id,
                'name' => $targetPatientRecord->name,
                'clinic_id' => $clinic->id,
                'file_number' => (string) $targetPatientRecord->id,
                'joined_at' => $targetPatientRecord->created_at?->toIso8601String(),
            ],
            'upcoming_appointment' => $appointmentData,
        ];
    }
}

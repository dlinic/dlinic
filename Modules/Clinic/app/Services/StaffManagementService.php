<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use Modules\Clinic\Http\Resources\Auth\ClinicStaffResource;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffManagementService
{
    public function __construct(
        protected RoleManagementService $roleService
    ) {}

    /**
     * List clinic staff with search, filters, and pagination.
     */
    public function listStaff(ClinicStaff $doctor, Request $request): array
    {
        $query = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->where('staff_type', '!=', 'doctor')
            ->with([
                'role.permissions',
                'branches',
                'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        if ($request->filled('staff_type')) {
            $staffType = strtolower((string) $request->staff_type) === 'nursing' ? 'nurse' : $request->staff_type;
            $query->where('staff_type', $staffType);
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $staffList         = $query->latest()->paginate($request->integer('per_page', 15));
        $enabledFeatureIds = $this->roleService->getEnabledFeatureIds((int) $doctor->clinic_id);

        $data = collect($staffList->items())->map(
            fn ($staff) => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray($request)
        );

        return [
            'success'    => true,
            'data'       => $data,
            'pagination' => [
                'total'        => $staffList->total(),
                'per_page'     => $staffList->perPage(),
                'current_page' => $staffList->currentPage(),
                'last_page'    => $staffList->lastPage(),
            ],
        ];
    }

    /**
     * Show a single staff member.
     */
    public function showStaff(ClinicStaff $doctor, int $id): array
    {
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->with([
                'role.permissions',
                'branches',
                'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            ])
            ->find($id);

        if (!$staff) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الموظف المطلوب غير موجود في هذه العيادة.'),
            ];
        }

        if ($staff->staff_type === 'doctor') {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكن إدارة حسابات الأطباء من شاشة إدارة الطاقم.'),
            ];
        }

        $enabledFeatureIds = $this->roleService->getEnabledFeatureIds((int) $doctor->clinic_id);

        return [
            'success'     => true,
            'status_code' => 200,
            'data'        => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ];
    }

    /**
     * Add a new staff member.
     */
    public function storeStaff(ClinicStaff $doctor, array $data): array
    {
        $escalationGuard = $this->roleService->authorizeRoleAssignment(
            $doctor,
            (int) ($data['role_id'] ?? 0),
            0
        );
        if ($escalationGuard !== null) {
            return $escalationGuard;
        }

        if ($limit = \App\Support\ClinicLimits::staffLimitMessage((int) $doctor->clinic_id, (array) ($data['branch_ids'] ?? []))) {
            return ['success' => false, 'status_code' => 422, 'message' => $limit];
        }

        $enabledFeatureIds = $this->roleService->getEnabledFeatureIds((int) $doctor->clinic_id);

        $staff = DB::transaction(function () use ($data, $doctor) {
            $staff = ClinicStaff::create([
                'clinic_id'  => $doctor->clinic_id,
                'role_id'    => $data['role_id'],
                'staff_type' => $data['staff_type'],
                'name'       => trim($data['name']),
                'name_en'    => \App\Support\LocalizationSanitizer::nullableString($data['name_en'] ?? null),
                'title_en'   => \App\Support\LocalizationSanitizer::nullableString($data['title_en'] ?? null),
                'specialty_en' => \App\Support\LocalizationSanitizer::nullableString($data['specialty_en'] ?? null),
                'bio_en'     => \App\Support\LocalizationSanitizer::nullableString($data['bio_en'] ?? null),
                'phone'      => trim($data['phone']),
                'email'      => !empty($data['email']) ? trim($data['email']) : null,
                'password'   => $data['password'],
                'is_active'  => true,
            ]);

            if (!empty($data['branch_ids'])) {
                $staff->branches()->sync($data['branch_ids']);
            }

            if (!empty($data['shift_start_time']) && !empty($data['shift_end_time'])) {
                $days = !empty($data['shift_days'])
                    ? $data['shift_days']
                    : ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];

                $primaryBranchId = !empty($data['branch_ids'])
                    ? $data['branch_ids'][0]
                    : (\Modules\Clinic\Models\Branch::where('clinic_id', $doctor->clinic_id)->value('id'));

                if ($primaryBranchId) {
                    foreach ($days as $day) {
                        \Modules\Appointment\Models\Schedule::create([
                            'clinic_id'       => $doctor->clinic_id,
                            'branch_id'       => $primaryBranchId,
                            'clinic_staff_id' => $staff->id,
                            'day_of_week'     => strtolower((string) $day),
                            'start_time'      => date('H:i:s', strtotime($data['shift_start_time'])),
                            'end_time'        => date('H:i:s', strtotime($data['shift_end_time'])),
                            'slot_duration'   => 30,
                            'is_active'       => true,
                        ]);
                    }
                }
            }

            return $staff;
        });

        $staff->load([
            'role.permissions',
            'branches',
            'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
        ]);

        return [
            'success'     => true,
            'status_code' => 201,
            'message'     => __('تم إضافة الموظف بنجاح.'),
            'data'        => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ];
    }

    /**
     * Update an existing staff member.
     */
    public function updateStaff(ClinicStaff $doctor, int $id, array $data): array
    {
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$staff) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الموظف المطلوب غير موجود في هذه العيادة.'),
            ];
        }

        if ($staff->staff_type === 'doctor') {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكن تعديل حسابات الأطباء من واجهة إدارة الطاقم.'),
            ];
        }

        if (array_key_exists('branch_ids', $data)
            && ($limit = \App\Support\ClinicLimits::staffLimitMessage((int) $doctor->clinic_id, (array) ($data['branch_ids'] ?? []), (int) $staff->id))) {
            return ['success' => false, 'status_code' => 422, 'message' => $limit];
        }

        if (isset($data['role_id'])) {
            $escalationGuard = $this->roleService->authorizeRoleAssignment(
                $doctor,
                (int) $data['role_id'],
                (int) $staff->id
            );
            if ($escalationGuard !== null) {
                return $escalationGuard;
            }
        }

        $enabledFeatureIds = $this->roleService->getEnabledFeatureIds((int) $doctor->clinic_id);
        $roleChanged       = isset($data['role_id']) && (int) $data['role_id'] !== (int) $staff->role_id;

        DB::transaction(function () use ($data, $staff, $roleChanged) {
            $updateData = [];

            if (isset($data['name'])) {
                $updateData['name'] = trim($data['name']);
            }
            if (isset($data['phone'])) {
                $updateData['phone'] = trim($data['phone']);
            }
            if (array_key_exists('email', $data)) {
                $updateData['email'] = !empty($data['email']) ? trim($data['email']) : null;
            }
            if (isset($data['staff_type'])) {
                $updateData['staff_type'] = $data['staff_type'];
            }
            if (isset($data['role_id'])) {
                $updateData['role_id'] = $data['role_id'];
            }
            if (!empty($data['password'])) {
                $updateData['password'] = $data['password'];
            }

            foreach (['name_en', 'title_en', 'specialty_en', 'bio_en'] as $englishField) {
                if (array_key_exists($englishField, $data)) {
                    $updateData[$englishField] = \App\Support\LocalizationSanitizer::nullableString(
                        is_scalar($data[$englishField]) ? (string) $data[$englishField] : null
                    );
                }
            }

            if (!empty($updateData)) {
                $staff->update($updateData);
            }

            if (!empty($data['password']) || $roleChanged) {
                $staff->tokens()->delete();
            }

            if (array_key_exists('branch_ids', $data)) {
                $staff->branches()->sync($data['branch_ids'] ?? []);
            }

            if (isset($data['shift_start_time']) && isset($data['shift_end_time'])) {
                \Modules\Appointment\Models\Schedule::where('clinic_staff_id', $staff->id)->delete();

                if (!empty($data['shift_start_time']) && !empty($data['shift_end_time'])) {
                    $days = !empty($data['shift_days'])
                        ? $data['shift_days']
                        : ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];

                    $primaryBranchId = !empty($data['branch_ids'])
                        ? $data['branch_ids'][0]
                        : ($staff->branches()->first()?->id ?? \Modules\Clinic\Models\Branch::where('clinic_id', $staff->clinic_id)->value('id'));

                    if ($primaryBranchId) {
                        foreach ($days as $day) {
                            \Modules\Appointment\Models\Schedule::create([
                                'clinic_id'       => $staff->clinic_id,
                                'branch_id'       => $primaryBranchId,
                                'clinic_staff_id' => $staff->id,
                                'day_of_week'     => strtolower((string) $day),
                                'start_time'      => date('H:i:s', strtotime($data['shift_start_time'])),
                                'end_time'        => date('H:i:s', strtotime($data['shift_end_time'])),
                                'slot_duration'   => 30,
                                'is_active'       => true,
                            ]);
                        }
                    }
                }
            }
        });

        $staff->load([
            'role.permissions',
            'branches',
            'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
        ]);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم تحديث بيانات الموظف بنجاح.') . ($roleChanged ? ' '.__('تم إنهاء جلسات الموظف لتطبيق الدور الجديد.') : ''),
            'data'        => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ];
    }

    /**
     * Toggle active/inactive status of a staff member.
     */
    public function toggleStaffStatus(ClinicStaff $doctor, int $id, bool $isActive): array
    {
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$staff) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الموظف المطلوب غير موجود في هذه العيادة.'),
            ];
        }

        if ($staff->staff_type === 'doctor') {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكن تعديل حالة حساب الطبيب من هذه الواجهة.'),
            ];
        }

        DB::transaction(function () use ($staff, $isActive) {
            $staff->update(['is_active' => $isActive]);

            if (!$isActive) {
                $staff->tokens()->delete();
            }
        });

        $enabledFeatureIds = $this->roleService->getEnabledFeatureIds((int) $doctor->clinic_id);
        $staff->load(['role.permissions', 'branches']);

        $message = $isActive
            ? __('تم تفعيل حساب الموظف بنجاح.')
            : __('تم إيقاف حساب الموظف وإنهاء جميع جلساته الفعالة.');

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => $message,
            'data'        => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ];
    }

    /**
     * Delete a staff member.
     */
    public function destroyStaff(ClinicStaff $doctor, int $id): array
    {
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$staff) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الموظف المطلوب غير موجود في هذه العيادة.'),
            ];
        }

        if ($staff->staff_type === 'doctor' || (int) $staff->id === (int) $doctor->id) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكن حذف حساب الطبيب أو مالك العيادة.'),
            ];
        }

        DB::transaction(function () use ($staff) {
            $staff->tokens()->delete();
            $staff->branches()->detach();
            $staff->delete();
        });

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم حذف الموظف بنجاح.'),
        ];
    }

    /**
     * Update permissions for a staff member.
     */
    public function updateStaffPermissions(ClinicStaff $doctor, int $id, array $permissions): array
    {
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->with(['role', 'branches'])
            ->find($id);

        if (!$staff) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الموظف المطلوب غير موجود في هذه العيادة.'),
            ];
        }

        if ($staff->staff_type === 'doctor' || (int) $staff->id === (int) $doctor->id) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكن تعديل صلاحيات حساب الطبيب من هذه الواجهة.'),
            ];
        }

        // A staff member with "manage staff" can only hand out permissions they hold themselves.
        // (A role shared with the actor is copied below, so only the permission ceiling applies.)
        if ($denial = $this->roleService->authorizeRoleMutation($doctor, null, $permissions)) {
            return $denial;
        }

        $enabledFeatureIds = $this->roleService->getEnabledFeatureIds((int) $doctor->clinic_id);

        DB::transaction(function () use ($staff, $doctor, $permissions) {
            $role = $staff->role;
            $isShared = $role ? ClinicStaff::where('clinic_id', $doctor->clinic_id)->where('role_id', $role->id)->count() > 1 : false;

            if (!$role || $role->is_default || $isShared) {
                $roleName = $role && !$role->is_default ? ($role->name . ' - ' . $staff->name) : ($staff->name . ' - دور مخصص');
                $role = \Modules\Clinic\Models\Role::create([
                    'clinic_id'  => $doctor->clinic_id,
                    'name'       => $roleName,
                    'is_default' => false,
                ]);
                $staff->update(['role_id' => $role->id]);
            }

            $this->roleService->syncRolePermissions($role, $permissions);
            $staff->tokens()->delete();
        });

        $staff->load(['role.permissions', 'branches']);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم تحديث صلاحيات الموظف بنجاح.'),
            'data'        => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ];
    }

    /**
     * List all active branches belonging to this clinic.
     */
    public function listBranches(ClinicStaff $doctor): Collection
    {
        return Branch::where('clinic_id', $doctor->clinic_id)
            ->where('status', 'active')
            ->orderBy('id', 'asc')
            ->get(['id', 'name', 'name_en', 'phone', 'address', 'address_en', 'google_maps_url', 'latitude', 'longitude', 'status']);
    }
}

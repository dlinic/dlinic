<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClinicService
{
    /**
     * Get paginated clinics list with search and multi-criteria filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 5): LengthAwarePaginator
    {
        $query = Clinic::query()
            ->with(['specialty', 'user', 'billings.package', 'app', 'staff']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('doctor_name', 'like', "%{$search}%")
                  ->orWhere('doctor_phone', 'like', "%{$search}%")
                  ->orWhere('doctor_email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['specialty_id'])) {
            $query->where('specialty_id', $filters['specialty_id']);
        }

        if (!empty($filters['package_id'])) {
            $packageId = $filters['package_id'];
            $query->whereHas('billings', function ($q) use ($packageId) {
                $q->where('package_id', $packageId);
            });
        }

        if (!empty($filters['subscription_date'])) {
            $date = $filters['subscription_date'];
            $query->whereHas('billings', function ($q) use ($date) {
                $q->where('starts_at', '<=', $date)
                  ->where('ends_at', '>=', $date);
            });
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Store a new clinic entity along with doctor owner, billing, features & app config.
     *
     * @param array $data
     * @param UploadedFile|null $logoFile
     * @return Clinic
     */
    public function store(array $data, ?UploadedFile $logoFile = null): Clinic
    {
        return DB::transaction(function () use ($data, $logoFile) {
            // Handle logo upload
            if ($logoFile) {
                $data['logo'] = $logoFile->store('clinics/logos', 'public');
            }

            $data['user_id'] = auth()->id();
            $data['status'] = $data['status'] ?? 'active';

            // Create Clinic
            $clinic = Clinic::create($data);

            // Fetch Package
            $package = Package::with('features')->findOrFail($data['package_id']);

            // Calculate subscription dates
            $startsAt = Carbon::parse($data['starts_at']);
            if (!empty($data['ends_at'])) {
                $endsAt = Carbon::parse($data['ends_at']);
            } else {
                $endsAt = $package->billing_cycle === 'yearly'
                    ? (clone $startsAt)->addYear()
                    : (clone $startsAt)->addMonth();
            }

            // 1. Create Subscription / Billing
            ClinicBilling::create([
                'clinic_id'     => $clinic->id,
                'package_id'    => $package->id,
                'amount'        => $package->price,
                'billing_cycle' => $package->billing_cycle,
                'starts_at'     => $startsAt->toDateString(),
                'ends_at'       => $endsAt->toDateString(),
                'auto_renew'    => false,
                'payment_status'=> 'paid',
            ]);

            // 2. Initial Feature Flags from Package
            foreach ($package->features as $feature) {
                ClinicFeature::create([
                    'clinic_id'  => $clinic->id,
                    'feature_id' => $feature->id,
                    'is_enabled' => true,
                    'price'      => $feature->price,
                    'enabled_at' => now(),
                ]);
            }

            // 3. Create ClinicApp Build config
            ClinicApp::create([
                'clinic_id'     => $clinic->id,
                'app_name'      => $clinic->name,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color,
                'status'        => 'draft',
            ]);

            // 4. Create Doctor Owner Role
            $role = Role::create([
                'clinic_id'  => $clinic->id,
                'name'       => 'طبيب معالج رئيسي (Owner)',
                'is_default' => true,
            ]);

            // Sync all active system permissions to Doctor Role
            $allPermissionIds = Permission::where('is_active', true)->pluck('id')->toArray();
            $role->permissions()->sync($allPermissionIds);

            // 5. Create Doctor Owner ClinicStaff
            ClinicStaff::create([
                'clinic_id'  => $clinic->id,
                'role_id'    => $role->id,
                'staff_type' => 'doctor',
                'name'       => $clinic->doctor_name,
                'phone'      => $clinic->doctor_phone,
                'email'      => $clinic->doctor_email,
                'password'   => bcrypt('123456789'),
                'is_active'  => true,
            ]);

            // 6. Log Activity
            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'user_id'      => auth()->id(),
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => Clinic::class,
                'subject_id'   => $clinic->id,
                'action'       => 'create_clinic',
                'description'  => "تم إنشاء العيادة '{$clinic->name}' وحساب الطبيب المالك '{$clinic->doctor_name}' بنجاح بواسطة Master Admin.",
            ]);

            return $clinic;
        });
    }

    /**
     * Update clinic data, doctor details, visual identity, or subscription package.
     *
     * @param Clinic $clinic
     * @param array $data
     * @param UploadedFile|null $logoFile
     * @return Clinic
     */
    public function update(Clinic $clinic, array $data, ?UploadedFile $logoFile = null): Clinic
    {
        return DB::transaction(function () use ($clinic, $data, $logoFile) {
            if ($logoFile) {
                if ($clinic->logo && Storage::disk('public')->exists($clinic->logo)) {
                    Storage::disk('public')->delete($clinic->logo);
                }
                $data['logo'] = $logoFile->store('clinics/logos', 'public');
            }

            $clinic->update($data);

            // Update Doctor Owner Staff Member
            $doctorStaff = $clinic->doctorOwner();
            if ($doctorStaff) {
                $doctorStaff->update([
                    'name'  => $data['doctor_name'],
                    'phone' => $data['doctor_phone'],
                    'email' => $data['doctor_email'] ?? $doctorStaff->email,
                ]);
            }

            // Check if package or dates changed
            $currentBilling = $clinic->activeSubscription();
            if ($currentBilling && (
                $currentBilling->package_id != $data['package_id'] ||
                $currentBilling->starts_at != $data['starts_at'] ||
                ($data['ends_at'] && $currentBilling->ends_at != $data['ends_at'])
            )) {
                $package = Package::findOrFail($data['package_id']);
                $startsAt = Carbon::parse($data['starts_at']);
                $endsAt = !empty($data['ends_at'])
                    ? Carbon::parse($data['ends_at'])
                    : ($package->billing_cycle === 'yearly' ? (clone $startsAt)->addYear() : (clone $startsAt)->addMonth());

                ClinicBilling::create([
                    'clinic_id'     => $clinic->id,
                    'package_id'    => $package->id,
                    'amount'        => $package->price,
                    'billing_cycle' => $package->billing_cycle,
                    'starts_at'     => $startsAt->toDateString(),
                    'ends_at'       => $endsAt->toDateString(),
                    'auto_renew'    => false,
                    'payment_status'=> 'paid',
                ]);
            }

            // Log activity
            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'user_id'      => auth()->id(),
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => Clinic::class,
                'subject_id'   => $clinic->id,
                'action'       => 'update_clinic',
                'description'  => "تم تحديث بيانات العيادة '{$clinic->name}' والهوية البصرية بواسطة Master Admin.",
            ]);

            return $clinic;
        });
    }

    /**
     * Toggle status (active/suspended) of a clinic.
     *
     * @param Clinic $clinic
     * @param string $status
     * @return Clinic
     */
    public function toggleStatus(Clinic $clinic, string $status): Clinic
    {
        $clinic->update(['status' => $status]);

        ActivityLog::create([
            'clinic_id'    => $clinic->id,
            'user_id'      => auth()->id(),
            'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
            'causer_id'    => auth()->id(),
            'subject_type' => Clinic::class,
            'subject_id'   => $clinic->id,
            'action'       => 'toggle_clinic_status',
            'description'  => "تم تغيير حالة العيادة '{$clinic->name}' إلى '{$status}'.",
        ]);

        return $clinic;
    }

    /**
     * Delete clinic if no operational data exists.
     *
     * @param Clinic $clinic
     * @return bool
     */
    public function delete(Clinic $clinic): bool
    {
        if ($clinic->hasOperationalData()) {
            return false;
        }

        if ($clinic->logo && Storage::disk('public')->exists($clinic->logo)) {
            Storage::disk('public')->delete($clinic->logo);
        }

        return (bool) $clinic->delete();
    }
}

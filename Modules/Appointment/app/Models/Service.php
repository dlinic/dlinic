<?php

declare(strict_types=1);

namespace Modules\Appointment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Branch;
use App\Models\Clinic;

class Service extends Model
{
    use HasFactory, BelongsToTenant;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',
        'branch_id',
        'title',
        'price',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'price'     => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * العيادة المالكة للخدمة.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * الفرع التابع له الخدمة (إذا كان null فالخدمة متاحة لكل فروع العيادة).
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * نطاق فلترة الخدمات حسب العيادة.
     */
    public function scopeForClinic(Builder $query, int $clinicId): Builder
    {
        return $query->where('clinic_id', $clinicId);
    }

    /**
     * نطاق فلترة الخدمات حسب الفرع (يشمل الخدمات الخاصة بالفرع والخدمات العامة لكل الفروع).
     */
    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        if ($branchId === null) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($branchId) {
            $q->whereNull('branch_id')
              ->orWhere('branch_id', $branchId);
        });
    }

    /**
     * نطاق فلترة الخدمات النشطة فقط.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}

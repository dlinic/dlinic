<?php

declare(strict_types=1);

namespace Modules\Appointment\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Clinic\Models\Branch;
use App\Models\Clinic;

class Service extends Model
{
    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected static function booted(): void
    {
        // A service may not run longer than the clinic's appointment slot (fixed-slot clinics only).
        static::saving(function (self $service) {
            if ($service->isDirty(['estimated_duration', 'is_active', 'branch_id'])) {
                \App\Support\ServiceSlotFit::guardService($service);
            }
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',
        'branch_id',
        'category_id',
        'title',
        'title_en',
        'price',
        'estimated_duration',
        'estimated_duration_en',
        'description',
        'description_en',
        'instructions',
        'instructions_en',
        'is_active',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['title', 'estimated_duration', 'description', 'instructions'];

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
     * التصنيف الطبي التابع له الخدمة (إذا كان null فالخدمة غير مصنفة).
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * نطاق فلترة الخدمات حسب العيادة.
     */
    public function scopeForClinic(Builder $query, int $clinicId): Builder
    {
        return $query->where('clinic_id', $clinicId);
    }

    /**
     * نطاق فلترة الخدمات حسب التصنيف.
     */
    public function scopeForCategory(Builder $query, ?int $categoryId): Builder
    {
        if ($categoryId === null) {
            return $query->whereNull('category_id');
        }

        return $query->where('category_id', $categoryId);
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

    /**
     * Estimated duration as shown to patients. Doctors often type just "30", so a
     * bare number gets the minutes unit; free text ("نصف ساعة") is kept as typed.
     */
    public function displayDuration(): ?string
    {
        $value = trim((string) $this->localized('estimated_duration'));
        if ($value === '') {
            return null;
        }

        $digits = strtr($value, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);

        return ctype_digit($digits)
            ? __('mobile.common.minutes_count', ['count' => (int) $digits])
            : $value;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Appointment\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Clinic;

class Category extends Model
{
    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',
        'name',
        'name_en',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name'];

    /**
     * العيادة المالكة للتصنيف.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * الخدمات الطبية التابعة لهذا التصنيف.
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'category_id');
    }

    /**
     * نطاق فلترة التصنيفات حسب العيادة.
     */
    public function scopeForClinic(Builder $query, int $clinicId): Builder
    {
        return $query->where('clinic_id', $clinicId);
    }
}

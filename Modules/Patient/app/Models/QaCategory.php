<?php

declare(strict_types=1);

namespace Modules\Patient\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaCategory extends Model
{
    use BelongsToTenant, HasFactory, HasLocalizedAttributes;

    protected $table = 'qa_categories';

    protected $fillable = [
        'clinic_id',
        'name',
        'name_en',
        'slug',
        'icon',
        'sort_order',
        'is_active',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(QaQuestion::class, 'category_id');
    }

    public function publishedQuestions(): HasMany
    {
        return $this->hasMany(QaQuestion::class, 'category_id')
            ->where('is_published', true)
            ->where('status', 'answered');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order', 'asc');
    }
}

<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;

class StoreProduct extends Model
{
    use BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'clinic_store_products';

    protected $fillable = [
        'clinic_id',
        'name',
        'name_en',
        'category',
        'category_en',
        'description',
        'description_en',
        'price',
        'stock',
        'image',
        'features',
        'features_en',
        'is_visible',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name', 'category', 'description', 'features'];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'features' => 'array',
        'features_en' => 'array',
        'is_visible' => 'boolean',
    ];
}

<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class StoreProduct extends Model
{
    use BelongsToTenant;

    protected $table = 'clinic_store_products';

    protected $fillable = ['clinic_id', 'name', 'category', 'description', 'price', 'stock', 'image', 'features', 'is_visible'];

    protected $casts = ['price' => 'decimal:2', 'stock' => 'integer', 'features' => 'array', 'is_visible' => 'boolean'];
}

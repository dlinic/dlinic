<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreFavorite extends Model
{
    use BelongsToTenant;

    protected $table = 'clinic_store_favorites';

    protected $fillable = ['clinic_id', 'patient_id', 'product_id'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }
}

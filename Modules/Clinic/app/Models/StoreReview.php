<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreReview extends Model
{
    use BelongsToTenant;

    protected $table = 'clinic_store_reviews';

    protected $fillable = ['clinic_id', 'patient_id', 'product_id', 'rating', 'comment', 'is_published'];

    protected $casts = ['rating' => 'integer', 'is_published' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }
}

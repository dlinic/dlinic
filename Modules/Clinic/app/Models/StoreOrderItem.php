<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasLocalizedAttributes;

class StoreOrderItem extends Model
{
    use HasLocalizedAttributes;

    protected $table = 'clinic_store_order_items';

    protected $fillable = ['order_id', 'product_id', 'product_name', 'product_name_en', 'unit_price', 'quantity', 'line_total'];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['product_name'];

    protected $casts = ['unit_price' => 'decimal:2', 'line_total' => 'decimal:2', 'quantity' => 'integer'];

    public function getConnectionName(): ?string
    {
        if (app()->runningUnitTests() || ! config('tenancy.multi_database', true)) {
            return null;
        }

        return config('tenancy.tenant_connection', 'tenant');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }
}

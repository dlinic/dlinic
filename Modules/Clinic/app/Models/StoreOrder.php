<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class StoreOrder extends Model
{
    use BelongsToTenant;

    protected $table = 'clinic_store_orders';

    protected $fillable = ['clinic_id', 'patient_id', 'order_number', 'customer_name', 'customer_phone', 'delivery_address', 'subtotal', 'shipping', 'total', 'payment_method', 'payment_status', 'status', 'notes'];

    protected $casts = ['subtotal' => 'decimal:2', 'shipping' => 'decimal:2', 'total' => 'decimal:2'];

    public function items()
    {
        return $this->hasMany(StoreOrderItem::class, 'order_id');
    }
}

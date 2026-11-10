<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DoctorPayoutRequest extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'doctor_payout_requests';

    protected $fillable = [
        'clinic_id',
        'clinic_staff_id',
        'requested_amount',
        'payout_method',
        'account_details',
        'status',
        'doctor_note',
        'admin_note',
        'transaction_reference',
        'processed_at',
        'processed_by',
    ];

    protected $casts = [
        'requested_amount' => 'decimal:2',
        'account_details'  => 'array',
        'processed_at'      => 'datetime',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctor()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->whereIn('status', ['approved', 'completed']);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }
}

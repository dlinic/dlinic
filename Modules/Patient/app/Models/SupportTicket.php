<?php

namespace Modules\Patient\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use App\Models\User;

class SupportTicket extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Patient\Database\Factories\SupportTicketFactory::new();
    }

    use HasFactory, BelongsToTenant;

    protected $table = 'support_tickets';

    protected $fillable = [
        'clinic_id',
        'subject',
        'description',
        'priority',
        'status',
        'assigned_to',
    ];

    /**
     * Relationship: SupportTicket belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: SupportTicket assigned to User (Master Admin).
     */
    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}

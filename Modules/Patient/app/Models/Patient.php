<?php

namespace Modules\Patient\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToTenant;
use App\Models\Clinic;
use Modules\Appointment\Models\Appointment;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Auth\Models\PatientOtp;
use Modules\Payment\Models\Payment;
use Modules\Chat\Models\ChatConversation;
use Modules\Notification\Models\DeviceToken;
use Modules\Clinic\Models\Review;

class Patient extends Authenticatable
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Patient\Database\Factories\PatientFactory::new();
    }

    use HasApiTokens, HasFactory, Notifiable, BelongsToTenant, SoftDeletes, \App\Models\Concerns\HasIdentityDocument;

    protected $table = 'patients';

    protected $fillable = [
        'clinic_id',
        'name',
        'phone',
        'email',
        'birth_date',
        'gender',
        'age',
        'notes',
        'password',
        'phone_verified_at',
        'global_profile_id',
        'locale',
        'theme_mode',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'birth_date' => 'date',
        'age' => 'integer',
        'phone_verified_at' => 'datetime',
        'notes' => 'array',
    ];

    /**
     * Relationship: Patient belongs to PatientGlobalProfile.
     */
    /**
     * Database notifications live in the central database, not the clinic one.
     */
    public function notifications()
    {
        return $this->morphMany(\App\Models\CentralDatabaseNotification::class, 'notifiable')->latest();
    }

    public function globalProfile()
    {
        return $this->belongsTo(PatientGlobalProfile::class, 'global_profile_id');
    }

    /**
     * Relationship: Patient belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Patient has many PatientOtps.
     */
    public function otps()
    {
        return $this->hasMany(PatientOtp::class);
    }

    /**
     * Relationship: Patient has many Appointments.
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Relationship: Patient has many Payments.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Relationship: Patient has many ChatConversations.
     */
    public function chatConversations()
    {
        return $this->hasMany(ChatConversation::class);
    }

    /**
     * Relationship: Patient has many DeviceTokens.
     */
    public function deviceTokens()
    {
        return $this->morphMany(DeviceToken::class, 'tokenable');
    }

    /**
     * Relationship: Patient has many Reviews.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Relationship: Patient has many LabReports.
     */
    public function labReports()
    {
        return $this->hasMany(\Modules\Patient\Models\LabReport::class, 'patient_id');
    }

    /**
     * Relationship: Patient has many Prescriptions.
     */
    public function prescriptions()
    {
        return $this->hasMany(\Modules\Patient\Models\Prescription::class, 'patient_id');
    }

    /**
     * Relationship: Patient has many MedicationRefillRequests.
     */
    public function refillRequests()
    {
        return $this->hasMany(\Modules\Patient\Models\MedicationRefillRequest::class, 'patient_id');
    }
}

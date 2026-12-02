<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;

class Role extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\RoleFactory::new();
    }

    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'roles';

    protected $fillable = [
        'clinic_id',
        'name',
        'name_en',
        'is_default',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name'];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Relationship: Role belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Role belongs to many Permissions.
     */
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission')->withTimestamps();
    }

    /**
     * Relationship: Role has many Staff members.
     */
    public function staff()
    {
        return $this->hasMany(ClinicStaff::class);
    }
}

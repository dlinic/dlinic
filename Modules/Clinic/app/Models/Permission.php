<?php

namespace Modules\Clinic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Clinic\Models\Feature;
use App\Traits\HasLocalizedAttributes;

class Permission extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\PermissionFactory::new();
    }

    use HasFactory, HasLocalizedAttributes;

    protected $table = 'permissions';

    protected $fillable = [
        'key',
        'name',
        'name_en',
        'description',
        'description_en',
        'is_active',
        'feature_id',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name', 'description'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the route key for the model (uses key instead of ID).
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /**
     * Scope to return active permissions.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if permission is currently assigned to any clinic roles.
     */
    public function inUse(): bool
    {
        return $this->roles()->exists();
    }

    /**
     * Relationship: Permission belongs to many Roles.
     */
    public function roles()
    {
        $role = new Role;
        $db = $role->getConnection()->getDatabaseName();
        $isSqlite = $role->getConnection()->getDriverName() === 'sqlite';
        $pivot = (! $isSqlite && $db) ? "{$db}.role_permission" : 'role_permission';

        return $this->belongsToMany(Role::class, $pivot)->withTimestamps();
    }

    /**
     * Relationship: Permission belongs to Feature (optional).
     */
    public function feature()
    {
        return $this->belongsTo(Feature::class);
    }
}

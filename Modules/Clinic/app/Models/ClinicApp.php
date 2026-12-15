<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;

class ClinicApp extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\ClinicAppFactory::new();
    }

    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'clinic_apps';

    protected $fillable = [
        'clinic_id',
        'app_name',
        'app_name_en',
        'app_mode',
        'icon',
        'splash_screen',
        'primary_color',
        'secondary_color',
        'android_package_name',
        'ios_bundle_id',
        'version',
        'min_supported_version',
        'build_number',
        'store_description',
        'store_description_en',
        'store_keywords',
        'store_keywords_en',
        'status',
        'google_play_url',
        'app_store_url',
        'rejection_reason',
        'build_logs',
        'build_artifacts',
        'build_queued_at',
        'build_started_at',
        'last_reported_version',
        'last_reported_build_id',
        'last_telemetry_ping_at',
        'crash_reports_count',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['app_name', 'store_description', 'store_keywords'];

    protected $casts = [
        'build_number'           => 'integer',
        'build_artifacts'        => 'array',
        'build_queued_at'        => 'datetime',
        'build_started_at'       => 'datetime',
        'last_telemetry_ping_at' => 'datetime',
        'crash_reports_count'    => 'integer',
    ];

    /**
     * Relationship: ClinicApp belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: ClinicApp has many Crash Logs.
     */
    public function crashLogs()
    {
        return $this->hasMany(\Modules\Clinic\Models\ClinicAppCrashLog::class, 'clinic_app_id');
    }

    public function getIconUrlAttribute(): ?string
    {
        return app(\App\Services\Storage\StorageConfigService::class)->resolvePublicAssetUrl($this->icon);
    }

    public function getIconThumbnailUrlAttribute(): ?string
    {
        return app(\App\Services\Storage\StorageConfigService::class)->resolvePublicThumbnailUrl($this->icon);
    }

    public function getSplashUrlAttribute(): ?string
    {
        return app(\App\Services\Storage\StorageConfigService::class)->resolvePublicAssetUrl($this->splash_screen);
    }

    public function getSplashThumbnailUrlAttribute(): ?string
    {
        return app(\App\Services\Storage\StorageConfigService::class)->resolvePublicThumbnailUrl($this->splash_screen);
    }
}

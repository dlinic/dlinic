<?php

namespace Modules\Clinic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCentral;
use App\Traits\HasLocalizedAttributes;

class AppVersion extends Model
{
    use BelongsToCentral, HasFactory, HasLocalizedAttributes;

    protected $table = 'app_versions';

    protected $fillable = [
        'platform',
        'app_type',
        'min_supported_version',
        'latest_version',
        'is_force_update',
        'google_play_url',
        'app_store_url',
        'update_title',
        'update_title_en',
        'update_message',
        'update_message_en',
        'is_active',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['update_title', 'update_message'];

    protected $casts = [
        'is_force_update' => 'boolean',
        'is_active'       => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \Modules\Clinic\Services\AppVersionService::forgetCheckCache();
        });

        static::deleted(static function (): void {
            \Modules\Clinic\Services\AppVersionService::forgetCheckCache();
        });
    }

    /**
     * Compare client version against minimum supported and latest version.
     */
    public function evaluateUpdate(string $clientVersion): array
    {
        $hasNewerVersion  = version_compare($clientVersion, $this->latest_version, '<');
        $needsForceUpdate = version_compare($clientVersion, $this->min_supported_version, '<')
            || ($this->is_force_update && $hasNewerVersion);

        $storeUrl = match ($this->platform) {
            'ios'   => $this->app_store_url,
            default => $this->google_play_url ?: $this->app_store_url,
        };

        return [
            'force_update'          => $needsForceUpdate,
            'update_available'      => $hasNewerVersion || $needsForceUpdate,
            'client_version'        => $clientVersion,
            'min_supported_version' => $this->min_supported_version,
            'latest_version'        => $this->latest_version,
            'store_url'             => $storeUrl,
            'title'                 => $this->localized('update_title') ?: __('تحديث جديد متوفر'),
            'message'               => $this->localized('update_message') ?: __('يرجى ترقية التطبيق للاستفادة من أحدث التحسينات الطبية والأمنية.'),
        ];
    }
}

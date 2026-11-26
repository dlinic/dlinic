<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use App\Traits\BelongsToCentral;

class PlatformSetting extends Model
{
    use BelongsToCentral, HasFactory;

    protected $table = 'platform_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Retrieve a setting by its key.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $record = self::where('key', $key)->first();
            return $record ? $record->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Set a setting value by its key.
     */
    public static function set(string $key, mixed $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
        );
    }

    /**
     * Check if global mobile maintenance mode is active.
     */
    public static function isMaintenanceMode(): bool
    {
        return self::get('mobile_maintenance_mode', '0') === '1';
    }

    /**
     * Retrieve current maintenance notice text.
     */
    public static function getMaintenanceMessage(): string
    {
        return self::get(
            'mobile_maintenance_message',
            'التطبيق تحت أعمال الصيانة والتحديثات المجدولة حالياً لتقديم أفضل رعاية طبية لكم. سنعود للعمل قريباً!'
        );
    }

    /**
     * Check if the incoming request is whitelisted to bypass maintenance mode.
     */
    public static function isBypassed(Request $request): bool
    {
        // 1. Secret bypass key header or query param
        $bypassKey = self::get('mobile_maintenance_bypass_key');
        if (! empty($bypassKey)) {
            if ($request->header('X-Maintenance-Bypass') === $bypassKey || $request->query('bypass_key') === $bypassKey) {
                return true;
            }
        }

        // 2. Client IP whitelist
        $bypassIps = self::get('mobile_maintenance_bypass_ips', '');
        if (! empty($bypassIps)) {
            $ips = array_map('trim', explode(',', $bypassIps));
            if (in_array($request->ip(), $ips, true)) {
                return true;
            }
        }

        // 3. Authenticated admin team bypass
        if (auth('web')->check()) {
            return true;
        }

        return false;
    }
}

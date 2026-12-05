<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Services\Tenancy\ClinicOperationLock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Models\AppVersion;

class AppVersionService
{
    public const ACTIVE_RULES_CACHE_KEY = 'app_version_active_rules_v1';

    public static function forgetCheckCache(): void
    {
        Cache::forget(self::ACTIVE_RULES_CACHE_KEY);
    }
    public function paginate(): LengthAwarePaginator
    {
        return AppVersion::query()
            ->select([
                'id',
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
                'created_at',
            ])
            ->latest()
            ->paginate(10);
    }

    public function store(array $data): AppVersion
    {
        $data['is_force_update'] = (bool) ($data['is_force_update'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return $this->withRuleLock(function () use ($data): AppVersion {
            $this->assertUniqueActiveRule($data['platform'], $data['app_type'], $data['is_active']);
            $created = AppVersion::create($data);
            self::forgetCheckCache();

            return $created;
        });
    }

    public function update(AppVersion $version, array $data): AppVersion
    {
        $data['is_force_update'] = (bool) ($data['is_force_update'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        return $this->withRuleLock(function () use ($version, $data): AppVersion {
            $version = $version->fresh();
            $this->assertUniqueActiveRule($data['platform'], $data['app_type'], $data['is_active'], $version->id);
            $version->update($data);
            self::forgetCheckCache();

            return $version->refresh();
        });
    }

    public function toggleForce(AppVersion $version): AppVersion
    {
        $version->update(['is_force_update' => ! $version->is_force_update]);
        self::forgetCheckCache();

        return $version->refresh();
    }

    public function toggleActive(AppVersion $version): AppVersion
    {
        return $this->withRuleLock(function () use ($version): AppVersion {
            $version = $version->fresh();
            $active = ! $version->is_active;
            $this->assertUniqueActiveRule($version->platform, $version->app_type, $active, $version->id);
            $version->update(['is_active' => $active]);
            self::forgetCheckCache();

            return $version->refresh();
        });
    }

    private function withRuleLock(callable $callback): mixed
    {
        return app(ClinicOperationLock::class)->runForDatabase('__app_version_rules__', $callback);
    }

    private function assertUniqueActiveRule(string $platform, string $appType, bool $active, ?int $exceptId = null): void
    {
        if ($active && AppVersion::query()->where('platform', $platform)->where('app_type', $appType)
            ->where('is_active', true)->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->exists()) {
            throw ValidationException::withMessages(['platform' => 'توجد قاعدة نشطة بالفعل لنظام التشغيل ونوع التطبيق المحددين.']);
        }
    }

    public function delete(AppVersion $version): void
    {
        $version->delete();
        self::forgetCheckCache();
    }

    public function check(string $platform, string $appType, string $clientVersion): ?array
    {
        $rules = Cache::remember(self::ACTIVE_RULES_CACHE_KEY, 300, static function (): array {
            return AppVersion::where('is_active', true)
                ->orderBy('id')
                ->get([
                    'id',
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
                ])
                ->map(static fn (AppVersion $version): array => [
                    'id' => (int) $version->id,
                    'platform' => (string) $version->platform,
                    'app_type' => (string) $version->app_type,
                    'min_supported_version' => (string) $version->min_supported_version,
                    'latest_version' => (string) $version->latest_version,
                    'is_force_update' => (bool) $version->is_force_update,
                    'google_play_url' => $version->google_play_url,
                    'app_store_url' => $version->app_store_url,
                    'update_title' => $version->update_title,
                    'update_title_en' => $version->update_title_en,
                    'update_message' => $version->update_message,
                    'update_message_en' => $version->update_message_en,
                    'is_active' => (bool) $version->is_active,
                ])
                ->all();
        });

        $matched = null;
        $bestScore = PHP_INT_MAX;

        foreach ($rules as $row) {
            if (! in_array($row['platform'], [$platform, 'all'], true)) {
                continue;
            }
            if (! in_array($row['app_type'], [$appType, 'unified'], true)) {
                continue;
            }

            $score = ($row['platform'] === $platform ? 0 : 2) + ($row['app_type'] === $appType ? 0 : 1);
            if ($score < $bestScore) {
                $bestScore = $score;
                $matched = $row;
            }
        }

        if ($matched === null) {
            return null;
        }

        $model = (new AppVersion())->forceFill($matched);

        return $model->evaluateUpdate($clientVersion);
    }
}

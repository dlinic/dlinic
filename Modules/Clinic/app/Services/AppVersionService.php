<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use App\Services\Tenancy\ClinicOperationLock;
use Modules\Clinic\Models\AppVersion;

class AppVersionService
{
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
            return AppVersion::create($data);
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
            return $version->refresh();
        });
    }

    public function toggleForce(AppVersion $version): AppVersion
    {
        $version->update(['is_force_update' => ! $version->is_force_update]);

        return $version->refresh();
    }

    public function toggleActive(AppVersion $version): AppVersion
    {
        return $this->withRuleLock(function () use ($version): AppVersion {
            $version = $version->fresh();
            $active = ! $version->is_active;
            $this->assertUniqueActiveRule($version->platform, $version->app_type, $active, $version->id);
            $version->update(['is_active' => $active]);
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
    }

    public function check(string $platform, string $appType, string $clientVersion): ?array
    {
        $rule = AppVersion::where('is_active', true)
            ->where(fn ($q) => $q->where('platform', $platform)->orWhere('platform', 'all'))
            ->where(fn ($q) => $q->where('app_type', $appType)->orWhere('app_type', 'unified'))
            ->orderByRaw('CASE WHEN platform = ? THEN 1 ELSE 2 END', [$platform])
            ->orderByRaw('CASE WHEN app_type = ? THEN 1 ELSE 2 END', [$appType])
            ->first();

        return $rule?->evaluateUpdate($clientVersion);
    }
}

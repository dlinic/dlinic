<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Models\PlatformBroadcast;
use Modules\Patient\Models\Patient;

class PlatformBroadcastService
{
    public function __construct(protected PushNotificationService $pushService) {}

    public function listingData(array $filters): array
    {
        $query = PlatformBroadcast::with(['admin', 'clinic'])->latest();
        foreach (['target_audience', 'platform'] as $key) {
            if (! empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('message', 'like', "%{$search}%"));
        }

        return [
            'broadcasts' => $query->paginate(15)->withQueryString(),
            'totalPatientTokens' => DeviceToken::whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class])->count(),
            'totalStaffTokens' => DeviceToken::whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class])->count(),
            'totalAllTokens' => DeviceToken::count(),
            'totalBroadcasts' => PlatformBroadcast::count(),
            'clinics' => Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function createData(): array
    {
        return [
            'clinics' => Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'counts' => [
                'all' => DeviceToken::count(),
                'patients' => DeviceToken::whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class])->count(),
                'doctors' => DeviceToken::whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class])->count(),
            ],
        ];
    }

    public function store(array $data, ?int $adminId, ?string $ip, ?string $userAgent): int
    {
        $audience = $data['target_audience'];
        $platform = $data['platform'];
        $clinicId = ! empty($data['clinic_id']) ? (int) $data['clinic_id'] : null;
        $tokensQuery = DeviceToken::query();

        if ($audience === 'patients') {
            $tokensQuery->whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class]);
        } elseif ($audience === 'doctors') {
            $tokensQuery->whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class]);
        } elseif ($audience === 'clinic' && $clinicId) {
            $patientIds = Patient::where('clinic_id', $clinicId)->pluck('id');
            $staffIds = ClinicStaff::where('clinic_id', $clinicId)->pluck('id');
            $tokensQuery->where(function ($q) use ($patientIds, $staffIds) {
                $q->where(fn ($sub) => $sub->whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class])->whereIn('tokenable_id', $patientIds))
                    ->orWhere(fn ($sub) => $sub->whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class])->whereIn('tokenable_id', $staffIds));
            });
        }

        if ($platform !== 'all') {
            $tokensQuery->where('platform', $platform);
        }

        $tokens = $tokensQuery->pluck('token')->filter()->unique()->values()->toArray();
        $count = count($tokens);
        if ($count > 0) {
            $this->pushService->send($tokens, $data['title'], $data['message'], [
                'type' => 'platform_broadcast',
                'target_audience' => $audience,
                'created_at' => now()->toIso8601String(),
            ]);
        }

        PlatformBroadcast::create([
            'user_id' => $adminId,
            'title' => $data['title'],
            'message' => $data['message'],
            'target_audience' => $audience,
            'clinic_id' => $clinicId,
            'platform' => $platform,
            'tokens_count' => $count,
            'status' => 'completed',
            'metadata' => ['sender_ip' => $ip, 'user_agent' => $userAgent],
        ]);

        return $count;
    }
}

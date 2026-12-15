<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Clinic;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Video-call relay (TURN) usage from Cloudflare's analytics, for the admin panel.
 *
 * Each call's relay credentials carry a tag naming the clinic and its doctor (see tagFor), so
 * Cloudflare reports usage per doctor. Calls made before tagging started show as "untagged".
 */
class TurnUsageService
{
    private const ENDPOINT = 'https://api.cloudflare.com/client/v4/graphql';

    private const BYTES_PER_GB = 1_000_000_000;

    public static function tagFor(int $clinicId, int $doctorId): string
    {
        return 'c'.$clinicId.'-d'.$doctorId;
    }

    public function isConfigured(): bool
    {
        return $this->accountId() !== '' && $this->token() !== '';
    }

    /**
     * Usage for one calendar month (Y-m), cached for ten minutes.
     *
     * @return array{configured: bool, error: ?string, month: string, egress_gb: float, ingress_gb: float,
     *     free_gb: float, free_used_percent: float, billable_gb: float, estimated_cost: float,
     *     price_per_gb: float, doctors: list<array<string, mixed>>, days: list<array{date: string, egress_gb: float}>}
     */
    public function month(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        if ($end->isFuture()) {
            $end = now()->endOfDay();
        }

        $freeGb = (float) config('services.webrtc.turn_free_gb', 1000);
        $price = (float) config('services.webrtc.turn_price_per_gb', 0.05);
        $empty = [
            'configured' => $this->isConfigured(), 'error' => null, 'month' => $start->format('Y-m'),
            'egress_gb' => 0.0, 'ingress_gb' => 0.0, 'free_gb' => $freeGb, 'free_used_percent' => 0.0,
            'billable_gb' => 0.0, 'estimated_cost' => 0.0, 'price_per_gb' => $price, 'doctors' => [], 'days' => [],
        ];
        if (! $this->isConfigured()) {
            return $empty;
        }

        $raw = Cache::remember('admin:turn-usage:'.$start->format('Y-m'), now()->addMinutes(10), function () use ($start, $end) {
            return $this->fetch($start->toDateString(), $end->toDateString());
        });
        if (isset($raw['error'])) {
            Cache::forget('admin:turn-usage:'.$start->format('Y-m'));

            return ['error' => $raw['error']] + $empty;
        }

        $egress = array_sum(array_column($raw['tags'], 'egress'));
        $ingress = array_sum(array_column($raw['tags'], 'ingress'));
        $egressGb = $egress / self::BYTES_PER_GB;
        $billable = max(0.0, $egressGb - $freeGb);

        return [
            'egress_gb' => round($egressGb, 3),
            'ingress_gb' => round($ingress / self::BYTES_PER_GB, 3),
            'free_used_percent' => $freeGb > 0 ? round(min(100, $egressGb / $freeGb * 100), 1) : 100.0,
            'billable_gb' => round($billable, 3),
            'estimated_cost' => round($billable * $price, 2),
            'doctors' => $this->doctors($raw['tags'], $egress, $billable * $price),
            'days' => $this->days($raw['hours']),
        ] + $empty;
    }

    /**
     * @return array{tags: list<array{tag: string, egress: int, ingress: int}>, hours: list<array{hour: string, egress: int}>}|array{error: string}
     */
    private function fetch(string $from, string $to): array
    {
        $query = 'query($account: String!, $from: Date!, $to: Date!) { viewer { accounts(filter: { accountTag: $account }) {
            byTag: callsTurnUsageAdaptiveGroups(filter: { date_geq: $from, date_leq: $to }, limit: 1000, orderBy: [sum_egressBytes_DESC]) {
                dimensions { customIdentifier } sum { egressBytes ingressBytes } }
            byHour: callsTurnUsageAdaptiveGroups(filter: { date_geq: $from, date_leq: $to }, limit: 1000, orderBy: [datetimeHour_ASC]) {
                dimensions { datetimeHour } sum { egressBytes } }
        } } }';

        try {
            $response = Http::withToken($this->token())->acceptJson()->timeout(8)->connectTimeout(4)
                ->post(self::ENDPOINT, ['query' => $query, 'variables' => ['account' => $this->accountId(), 'from' => $from, 'to' => $to]]);
        } catch (\Throwable $e) {
            Log::warning('[TURN usage] Cloudflare unreachable', ['error' => $e->getMessage()]);

            return ['error' => 'unreachable'];
        }

        $account = $response->json('data.viewer.accounts.0');
        if (! $response->successful() || ! is_array($account)) {
            $message = (string) ($response->json('errors.0.message') ?? ('HTTP '.$response->status()));
            Log::warning('[TURN usage] Cloudflare refused', ['status' => $response->status(), 'error' => $message]);

            return ['error' => $message];
        }

        return [
            'tags' => array_map(static fn (array $row) => [
                'tag' => (string) ($row['dimensions']['customIdentifier'] ?? ''),
                'egress' => (int) ($row['sum']['egressBytes'] ?? 0),
                'ingress' => (int) ($row['sum']['ingressBytes'] ?? 0),
            ], $account['byTag'] ?? []),
            'hours' => array_map(static fn (array $row) => [
                'hour' => (string) ($row['dimensions']['datetimeHour'] ?? ''),
                'egress' => (int) ($row['sum']['egressBytes'] ?? 0),
            ], $account['byHour'] ?? []),
        ];
    }

    /**
     * One row per doctor, largest first, with each one's share of the month and of the estimated bill.
     *
     * @param  list<array{tag: string, egress: int, ingress: int}>  $tags
     * @return list<array<string, mixed>>
     */
    private function doctors(array $tags, int $totalEgress, float $totalCost): array
    {
        $rows = [];
        foreach ($tags as $row) {
            $key = preg_match('/^c(\d+)-d(\d+)$/', $row['tag'], $m) ? $row['tag'] : '';
            $rows[$key] ??= ['tag' => $key, 'clinic_id' => $key !== '' ? (int) $m[1] : null, 'egress' => 0, 'ingress' => 0];
            $rows[$key]['egress'] += $row['egress'];
            $rows[$key]['ingress'] += $row['ingress'];
        }

        $clinicIds = array_filter(array_column($rows, 'clinic_id'));
        $clinics = $clinicIds ? Clinic::withoutGlobalScopes()->whereIn('id', $clinicIds)->get()->keyBy('id') : collect();

        $out = array_map(function (array $row) use ($clinics, $totalEgress, $totalCost) {
            $clinic = $row['clinic_id'] ? $clinics->get($row['clinic_id']) : null;
            $share = $totalEgress > 0 ? $row['egress'] / $totalEgress : 0;

            return [
                'tag' => $row['tag'],
                'doctor_name' => $clinic?->doctor_name,
                'clinic_name' => $clinic?->name,
                'clinic_id' => $row['clinic_id'],
                'egress_gb' => round($row['egress'] / self::BYTES_PER_GB, 3),
                'ingress_gb' => round($row['ingress'] / self::BYTES_PER_GB, 3),
                'share_percent' => round($share * 100, 1),
                'estimated_cost' => round($totalCost * $share, 2),
            ];
        }, array_values($rows));

        usort($out, static fn (array $a, array $b) => $b['egress_gb'] <=> $a['egress_gb']);

        return $out;
    }

    /**
     * @param  list<array{hour: string, egress: int}>  $hours
     * @return list<array{date: string, egress_gb: float}>
     */
    private function days(array $hours): array
    {
        $days = [];
        foreach ($hours as $row) {
            if ($row['hour'] === '') {
                continue;
            }
            $date = Carbon::parse($row['hour'])->setTimezone(config('app.timezone'))->toDateString();
            $days[$date] = ($days[$date] ?? 0) + $row['egress'];
        }
        ksort($days);

        return array_map(static fn (string $date, int $bytes) => ['date' => $date, 'egress_gb' => round($bytes / self::BYTES_PER_GB, 3)], array_keys($days), $days);
    }

    private function accountId(): string
    {
        return trim((string) config('services.webrtc.cloudflare_account_id', ''));
    }

    private function token(): string
    {
        return trim((string) config('services.webrtc.cloudflare_analytics_token', ''));
    }
}

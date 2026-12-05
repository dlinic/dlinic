<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\ClinicPaymentGateway;
use App\Services\Tenancy\TenantManager;
use App\Support\SchemaCache;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;

class ClinicPaymentGatewayOverviewController extends Controller
{
    /**
     * Display a centralized overview of all clinic payment gateways and Paymob sub-accounts.
     */
    public function index(Request $request): View
    {
        $gatewayFilter = $request->query('gateway'); // paymob, all
        $statusFilter  = $request->query('status');  // active, inactive, not_configured
        $search        = $request->query('search');
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $hasClinicFeatureIsActive = SchemaCache::hasColumn('clinic_features', 'is_active', (new ClinicFeature())->getConnectionName());

            $query = Clinic::select(['id', 'slug', 'name', 'doctor_name', 'doctor_phone'])
                ->with([
                    'paymentGateways:id,clinic_id,clinic_staff_id,gateway_name,is_active,api_key,integration_id_card,integration_id_wallet,hmac_secret,currency,extra_settings',
                ])
                ->withExists(['clinicFeatures as has_online_payments' => function ($q) use ($hasClinicFeatureIsActive) {
                    $q->where('is_enabled', true)
                        ->when($hasClinicFeatureIsActive, fn ($sq) => $sq->where('is_active', true))
                        ->whereHas('feature', fn ($fq) => $fq->where('key', 'online-payments'));
                }])
                ->latest('id');

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('doctor_name', 'like', "%{$search}%")
                      ->orWhere('doctor_phone', 'like', "%{$search}%");
                });
            }

            if ($gatewayFilter === 'paymob') {
                $query->whereHas('paymentGateways', function ($q) use ($gatewayFilter) {
                    $q->where('gateway_name', $gatewayFilter);
                });
            }

            if ($statusFilter === 'active') {
                $query->whereHas('paymentGateways', function ($q) {
                    $q->where('is_active', true);
                });
            } elseif ($statusFilter === 'inactive') {
                $query->whereHas('paymentGateways')
                    ->whereDoesntHave('paymentGateways', function ($q) {
                        $q->where('is_active', true);
                    });
            } elseif ($statusFilter === 'not_configured') {
                $query->whereDoesntHave('paymentGateways');
            }

            $clinics = $query->paginate(15)->withQueryString();
            $this->attachGatewayOverviewMetadata($clinics->getCollection());

            $totalClinics = Clinic::count();
            $gatewayStats = ClinicPaymentGateway::withoutGlobalScopes()
                ->selectRaw('COUNT(*) as total_gateways')
                ->selectRaw('COUNT(DISTINCT clinic_id) as configured_clinics')
                ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_gateways')
                ->selectRaw("SUM(CASE WHEN gateway_name = 'paymob' AND is_active = 1 THEN 1 ELSE 0 END) as paymob_sub_accounts")
                ->first();
            $configuredClinics = (int) ($gatewayStats->configured_clinics ?? 0);
            $activeGateways = (int) ($gatewayStats->active_gateways ?? 0);
            $paymobSubAccounts = (int) ($gatewayStats->paymob_sub_accounts ?? 0);
            $unconfiguredCount = max(0, $totalClinics - $configuredClinics);

            return view('admin.clinic_gateways.index', compact(
                'clinics',
                'totalClinics',
                'activeGateways',
                'paymobSubAccounts',
                'unconfiguredCount',
                'gatewayFilter',
                'statusFilter',
                'search'
            ));
        }

        $allClinicsQuery = Clinic::select(['id', 'slug', 'name', 'doctor_name', 'doctor_phone', 'database_name'])->latest('id');
        if ($search) {
            $allClinicsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('doctor_name', 'like', "%{$search}%")
                  ->orWhere('doctor_phone', 'like', "%{$search}%");
            });
        }

        $needsGatewayFilter = $gatewayFilter === 'paymob'
            || in_array($statusFilter, ['active', 'inactive', 'not_configured'], true);
        $configuredClinicIds = [];
        $activeClinicIds = [];
        $paymobClinicIds = [];
        $configuredClinics = 0;
        $activeGateways = 0;
        $paymobSubAccounts = 0;

        $tenantManager->forEachDatabase(function () use (
            $needsGatewayFilter,
            &$configuredClinicIds,
            &$activeClinicIds,
            &$paymobClinicIds,
            &$configuredClinics,
            &$activeGateways,
            &$paymobSubAccounts
        ): void {
            $stats = ClinicPaymentGateway::withoutGlobalScopes()
                ->selectRaw('COUNT(DISTINCT clinic_id) as configured_clinics')
                ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_gateways')
                ->selectRaw("SUM(CASE WHEN gateway_name = 'paymob' AND is_active = 1 THEN 1 ELSE 0 END) as paymob_sub_accounts")
                ->first();
            $configuredClinics += (int) ($stats->configured_clinics ?? 0);
            $activeGateways += (int) ($stats->active_gateways ?? 0);
            $paymobSubAccounts += (int) ($stats->paymob_sub_accounts ?? 0);

            if ($needsGatewayFilter) {
                $perClinic = ClinicPaymentGateway::withoutGlobalScopes()
                    ->select('clinic_id')
                    ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_cnt')
                    ->selectRaw("SUM(CASE WHEN gateway_name = 'paymob' THEN 1 ELSE 0 END) as paymob_cnt")
                    ->groupBy('clinic_id')
                    ->get();

                foreach ($perClinic as $row) {
                    $cId = (int) $row->clinic_id;
                    $configuredClinicIds[] = $cId;
                    if ((int) $row->active_cnt > 0) {
                        $activeClinicIds[] = $cId;
                    }
                    if ((int) $row->paymob_cnt > 0) {
                        $paymobClinicIds[] = $cId;
                    }
                }
            }
        });

        if ($gatewayFilter === 'paymob') {
            $allClinicsQuery->whereIntegerInRaw('id', array_values(array_unique($paymobClinicIds)) ?: [0]);
        }

        if ($statusFilter === 'active') {
            $allClinicsQuery->whereIntegerInRaw('id', array_values(array_unique($activeClinicIds)) ?: [0]);
        } elseif ($statusFilter === 'inactive') {
            $inactiveIds = array_values(array_diff(array_unique($configuredClinicIds), array_unique($activeClinicIds)));
            $allClinicsQuery->whereIntegerInRaw('id', $inactiveIds ?: [0]);
        } elseif ($statusFilter === 'not_configured') {
            $uniqueConfigured = array_values(array_unique($configuredClinicIds));
            if ($uniqueConfigured !== []) {
                $allClinicsQuery->whereIntegerNotInRaw('id', $uniqueConfigured);
            }
        }

        $clinics = $allClinicsQuery->paginate(15)->withQueryString();

        if ($clinics->isNotEmpty()) {
            $onlinePaymentsFeatureId = Feature::where('key', 'online-payments')->value('id');
            $gatewaysByClinic = collect();
            $hasOnlinePaymentsByClinic = [];

            foreach ($clinics->getCollection()->groupBy(fn (Clinic $c): string => $c->getDatabaseName()) as $dbName => $dbClinics) {
                $pageDbClinicIds = $dbClinics->pluck('id')->all();
                $tenantManager->runInDatabase((string) $dbName, function () use (
                    $pageDbClinicIds,
                    $onlinePaymentsFeatureId,
                    &$gatewaysByClinic,
                    &$hasOnlinePaymentsByClinic
                ): void {
                    $rows = ClinicPaymentGateway::withoutGlobalScopes()
                        ->select(['id', 'clinic_id', 'clinic_staff_id', 'gateway_name', 'is_active', 'api_key', 'integration_id_card', 'integration_id_wallet', 'hmac_secret', 'currency', 'extra_settings'])
                        ->whereIn('clinic_id', $pageDbClinicIds)
                        ->get()
                        ->groupBy('clinic_id');
                    foreach ($rows as $cId => $list) {
                        $gatewaysByClinic->put($cId, $list);
                    }

                    if ($onlinePaymentsFeatureId) {
                        $hasIsActive = SchemaCache::hasColumn('clinic_features', 'is_active', (new ClinicFeature())->getConnectionName());
                        $enabledClinicIds = ClinicFeature::withoutGlobalScopes()
                            ->where('feature_id', $onlinePaymentsFeatureId)
                            ->whereIn('clinic_id', $pageDbClinicIds)
                            ->where('is_enabled', true)
                            ->when($hasIsActive, fn ($q) => $q->where('is_active', true))
                            ->pluck('clinic_id')
                            ->all();
                        foreach ($enabledClinicIds as $cId) {
                            $hasOnlinePaymentsByClinic[(int) $cId] = true;
                        }
                    }
                });
            }

            foreach ($clinics->getCollection() as $clinic) {
                $clinic->setRelation('paymentGateways', $gatewaysByClinic->get($clinic->id, collect()));
                $clinic->setAttribute('has_online_payments', isset($hasOnlinePaymentsByClinic[(int) $clinic->id]));
            }
        }

        $this->attachGatewayOverviewMetadata($clinics->getCollection());

        $totalClinics = Clinic::count();
        $unconfiguredCount = max(0, $totalClinics - $configuredClinics);

        return view('admin.clinic_gateways.index', compact(
            'clinics',
            'totalClinics',
            'activeGateways',
            'paymobSubAccounts',
            'unconfiguredCount',
            'gatewayFilter',
            'statusFilter',
            'search'
        ));
    }

    /**
     * Resolve each clinic's primary gateway and configured flag once so Blade never decrypts credentials repeatedly.
     */
    private function attachGatewayOverviewMetadata(\Illuminate\Support\Collection $clinics): void
    {
        foreach ($clinics as $clinic) {
            $gateways = $clinic->paymentGateways ?? collect();
            $configuredById = [];

            foreach ($gateways as $gw) {
                $configuredById[$gw->id] = $gw->isConfigured();
            }

            $primaryGateway = $gateways->first(fn ($gw) => $gw->is_active && ($configuredById[$gw->id] ?? false))
                ?? $gateways->first(fn ($gw) => $gw->is_active)
                ?? $gateways->first(fn ($gw) => ($configuredById[$gw->id] ?? false))
                ?? $gateways->first();

            $clinic->setAttribute('overview_primary_gateway', $primaryGateway);
            $clinic->setAttribute(
                'overview_is_configured',
                $primaryGateway !== null && ($configuredById[$primaryGateway->id] ?? false)
            );
            $clinic->setAttribute('overview_active_doctors_count', $gateways->where('is_active', true)->count());
            $clinic->setAttribute('overview_total_gateways_count', $gateways->count());
        }
    }
}

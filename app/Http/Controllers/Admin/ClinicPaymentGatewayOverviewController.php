<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\ClinicPaymentGateway;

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

        $query = Clinic::select(['id', 'slug', 'name', 'doctor_name', 'doctor_phone'])
            ->with([
                'paymentGateways:id,clinic_id,clinic_staff_id,gateway_name,is_active,api_key,integration_id_card,integration_id_wallet,hmac_secret,currency,extra_settings',
            ])
            ->withExists(['clinicFeatures as has_online_payments' => function ($q) {
                $q->where('is_enabled', true)
                    ->when(\Illuminate\Support\Facades\Schema::hasColumn('clinic_features', 'is_active'), fn ($sq) => $sq->where('is_active', true))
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

        // Calculate statistics across all clinic & doctor-scoped gateways in minimal aggregate queries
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
}

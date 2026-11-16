<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Payment\Models\ClinicPaymentGateway;

class ClinicPaymentGatewayOverviewController extends Controller
{
    /**
     * Display a centralized overview of all clinic payment gateways and Paymob sub-accounts.
     */
    public function index(Request $request): View
    {
        $gatewayFilter = $request->query('gateway'); // paymob, moyasar, all
        $statusFilter  = $request->query('status');  // active, inactive, not_configured
        $search        = $request->query('search');

        $query = Clinic::with(['paymentGateway', 'specialty', 'activeSubscription'])->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('doctor_name', 'like', "%{$search}%")
                  ->orWhere('doctor_phone', 'like', "%{$search}%");
            });
        }

        if ($gatewayFilter && in_array($gatewayFilter, ['paymob', 'moyasar'], true)) {
            $query->whereHas('paymentGateway', function ($q) use ($gatewayFilter) {
                $q->where('gateway_name', $gatewayFilter);
            });
        }

        if ($statusFilter === 'active') {
            $query->whereHas('paymentGateway', function ($q) {
                $q->where('is_active', true);
            });
        } elseif ($statusFilter === 'inactive') {
            $query->whereHas('paymentGateway', function ($q) {
                $q->where('is_active', false);
            });
        } elseif ($statusFilter === 'not_configured') {
            $query->whereDoesntHave('paymentGateway');
        }

        $clinics = $query->paginate(15)->withQueryString();

        // Calculate statistics for the overview cards
        $totalClinics       = Clinic::count();
        $totalGateways      = ClinicPaymentGateway::whereNull('clinic_staff_id')->count();
        $activeGateways     = ClinicPaymentGateway::whereNull('clinic_staff_id')->where('is_active', true)->count();
        $paymobSubAccounts  = ClinicPaymentGateway::whereNull('clinic_staff_id')->where('gateway_name', 'paymob')->where('is_active', true)->count();
        $unconfiguredCount  = max(0, $totalClinics - $totalGateways);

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

<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\ClinicStoreService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClinicStoreController extends Controller
{
    public function __construct(
        protected ClinicStoreService $clinicStoreService
    ) {}

    protected function resolveActiveClinicId(Request $request): ?int
    {
        $id = $request->query('clinic_id')
            ?? $request->query('doctor_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);

        return $id ? (int) $id : null;
    }

    public function index(Request $request): View
    {
        $clinicId = $this->resolveActiveClinicId($request);
        $data = $this->clinicStoreService->getCatalogData($clinicId);

        return view('mobile.store.index', [
            'data' => $data,
            'clinic' => $data['clinic'] ?? null,
            'clinicName' => $data['clinic_name'] ?? 'العيادة التخصصية',
            'doctorName' => $data['doctor_name'] ?? 'طبيب العيادة',
        ]);
    }

    public function productDetails(Request $request, int|string|null $id = 101): View
    {
        $id = $id ? (int) $id : 101;
        $clinicId = $this->resolveActiveClinicId($request);
        $data = $this->clinicStoreService->getProductDetailData($id, $clinicId);

        return view('mobile.store.product-details', [
            'data' => $data,
            'clinic' => $data['clinic'] ?? null,
            'clinicName' => $data['clinic_name'] ?? 'العيادة التخصصية',
            'doctorName' => $data['doctor_name'] ?? 'طبيب العيادة',
        ]);
    }

    public function cart(Request $request): View
    {
        $clinicId = $this->resolveActiveClinicId($request);
        $data = $this->clinicStoreService->getCartCheckoutData($clinicId);

        return view('mobile.store.cart', [
            'data' => $data,
            'clinic' => $data['clinic'] ?? null,
            'clinicName' => $data['clinic_name'] ?? 'العيادة التخصصية',
            'doctorName' => $data['doctor_name'] ?? 'طبيب العيادة',
        ]);
    }

    public function checkout(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $clinicId = $this->resolveActiveClinicId($request);
        $order = $this->clinicStoreService->createOrder($request->all(), $clinicId);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تأكيد طلبك بنجاح وجاري تجهيز الشحنة.',
                'order' => $order,
                'redirect_url' => route('mobile.store.order-tracking', array_filter([
                    'order_id' => $order['id'],
                    'clinic_id' => $clinicId,
                ])),
            ]);
        }

        return redirect()->route('mobile.store.order-tracking', array_filter([
            'order_id' => $order['id'],
            'clinic_id' => $clinicId,
        ]))->with('status', 'تم تأكيد طلبك بنجاح وجاري تجهيز الشحنة.');
    }

    public function orderTracking(Request $request): View
    {
        $clinicId = $this->resolveActiveClinicId($request);
        $orderId = $request->query('order_id');
        $data = $this->clinicStoreService->getOrderTrackingData($clinicId, $orderId);

        return view('mobile.store.order-tracking', [
            'data' => $data,
            'clinic' => $data['clinic'] ?? null,
            'clinicName' => $data['clinic_name'] ?? 'العيادة التخصصية',
            'doctorName' => $data['doctor_name'] ?? 'طبيب العيادة',
        ]);
    }

    public function ordersHistory(Request $request): View
    {
        $clinicId = $this->resolveActiveClinicId($request);
        $data = $this->clinicStoreService->getOrdersHistoryData($clinicId);

        return view('mobile.store.orders-history', [
            'data' => $data,
            'clinic' => $data['clinic'] ?? null,
            'clinicName' => $data['clinic_name'] ?? 'العيادة التخصصية',
            'doctorName' => $data['doctor_name'] ?? 'طبيب العيادة',
        ]);
    }

    public function wishlistReviews(Request $request): View
    {
        $clinicId = $this->resolveActiveClinicId($request);
        $data = $this->clinicStoreService->getWishlistReviewsData($clinicId);

        return view('mobile.store.wishlist-reviews', [
            'data' => $data,
            'clinic' => $data['clinic'] ?? null,
            'clinicName' => $data['clinic_name'] ?? 'العيادة التخصصية',
            'doctorName' => $data['doctor_name'] ?? 'طبيب العيادة',
        ]);
    }
}

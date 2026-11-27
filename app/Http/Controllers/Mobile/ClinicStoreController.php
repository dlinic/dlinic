<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Services\Mobile\ClinicStoreService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClinicStoreController extends Controller
{
    use SerializesMobileApiPayload;

    public function __construct(
        protected ClinicStoreService $clinicStoreService
    ) {}

    protected function resolveActiveClinicId(Request $request): ?int
    {
        $id = $request->query('clinic_id')
            ?? $request->query('doctor_id')
            ?? $request->header('X-Clinic-ID')
            ?? $request->input('clinic_id')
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

    public function productDetails(Request $request, int|string|null $id = null): View
    {
        $id = $id ? (int) $id : 0;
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

    public function addToCart(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'clinic_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $clinicId = $this->resolveActiveClinicId($request);

        $this->clinicStoreService->addToCart(
            (int) $validated['product_id'],
            (int) ($validated['quantity'] ?? 1),
            $clinicId,
        );

        $cartCount = collect($this->clinicStoreService->getCartItems($clinicId))->sum('quantity');

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => 'تمت إضافة المنتج إلى سلتك.',
                'cart_count' => $cartCount,
            ]);
        }

        return redirect()->route('mobile.store.cart', array_filter(['clinic_id' => $clinicId]));
    }

    public function updateCartItem(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'between:0,20'],
            'clinic_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $this->clinicStoreService->updateCartItem((int) $validated['product_id'], (int) $validated['quantity'], $this->resolveActiveClinicId($request));
        return $request->wantsJson() || $request->ajax()
            ? $this->mobileApiResponse(['success' => true, 'message' => 'تم تحديث السلة.'])
            : redirect()->route('mobile.store.cart', array_filter(['clinic_id' => $this->resolveActiveClinicId($request)]));
    }

    public function toggleFavorite(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['product_id' => ['required', 'integer', 'min:1'], 'clinic_id' => ['nullable', 'integer', 'min:1']]);
        $added = $this->clinicStoreService->toggleFavorite((int) $validated['product_id'], $this->resolveActiveClinicId($request));
        return $request->wantsJson() || $request->ajax()
            ? $this->mobileApiResponse(['success' => true, 'is_favorite' => $added, 'message' => $added ? 'تمت إضافة المنتج للمفضلة.' : 'تم حذف المنتج من المفضلة.'])
            : back()->with('success', $added ? 'تمت إضافة المنتج للمفضلة.' : 'تم حذف المنتج من المفضلة.');
    }

    public function saveReview(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'clinic_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $this->clinicStoreService->saveReview((int) $validated['product_id'], (int) $validated['rating'], $validated['comment'] ?? null, $this->resolveActiveClinicId($request));
        return $request->wantsJson() || $request->ajax()
            ? $this->mobileApiResponse(['success' => true, 'message' => 'تم حفظ تقييمك.'])
            : back()->with('success', 'تم حفظ تقييمك.');
    }

    public function checkout(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', new \App\Rules\ValidPhoneNumber()],
            'delivery_address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'clinic_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $clinicId = $this->resolveActiveClinicId($request);
        $order = $this->clinicStoreService->createOrder($validated, $clinicId);

        $targetOrderId = $order['order_number'] ?? $order['id'] ?? null;

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => 'تم تسجيل طلبك لدى العيادة، والدفع عند الاستلام بعد التأكيد.',
                'order' => $order,
                'redirect_url' => route('mobile.store.order-tracking', array_filter([
                    'order_id' => $targetOrderId,
                    'clinic_id' => $clinicId,
                ])),
            ]);
        }

        return redirect()->route('mobile.store.order-tracking', array_filter([
            'order_id' => $targetOrderId,
            'clinic_id' => $clinicId,
        ]))->with('status', 'تم تسجيل طلبك لدى العيادة، والدفع عند الاستلام بعد التأكيد.');
    }

    public function cancelOrder(Request $request, string $orderId): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $clinicId = $this->resolveActiveClinicId($request);
        $order = $this->clinicStoreService->cancelOrder($orderId, $clinicId);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => 'تم إلغاء الطلب بنجاح واستعادة المنتجات إلى المخزون.',
                'order' => $order,
            ]);
        }

        return redirect()->route('mobile.store.order-tracking', array_filter([
            'order_id' => $orderId,
            'clinic_id' => $clinicId,
        ]))->with('status', 'تم إلغاء الطلب بنجاح واستعادة المنتجات إلى المخزون.');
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

<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\ClinicStoreService;
use Illuminate\Contracts\View\View;

class ClinicStoreController extends Controller
{
    public function __construct(
        protected ClinicStoreService $clinicStoreService
    ) {}

    public function index(): View
    {
        $data = $this->clinicStoreService->getCatalogData();
        return view('mobile.store.index', compact('data'));
    }

    public function productDetails(int $id = 101): View
    {
        $data = $this->clinicStoreService->getProductDetailData($id);
        return view('mobile.store.product-details', compact('data'));
    }

    public function cart(): View
    {
        $data = $this->clinicStoreService->getCartCheckoutData();
        return view('mobile.store.cart', compact('data'));
    }

    public function orderTracking(): View
    {
        $data = $this->clinicStoreService->getOrderTrackingData();
        return view('mobile.store.order-tracking', compact('data'));
    }

    public function ordersHistory(): View
    {
        $data = $this->clinicStoreService->getOrdersHistoryData();
        return view('mobile.store.orders-history', compact('data'));
    }

    public function wishlistReviews(): View
    {
        $data = $this->clinicStoreService->getWishlistReviewsData();
        return view('mobile.store.wishlist-reviews', compact('data'));
    }
}

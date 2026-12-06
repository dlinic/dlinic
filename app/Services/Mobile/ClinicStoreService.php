<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Clinic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Clinic\Models\StoreFavorite;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreOrderItem;
use Modules\Clinic\Models\StoreProduct;
use Modules\Clinic\Models\StoreReview;

class ClinicStoreService
{
    protected function resolveClinic(?int $clinicId = null): Clinic
    {
        $patient = $this->currentPatient();
        $resolvedClinicId = $clinicId ?? $patient?->clinic_id ?? session('active_clinic_id');
        abort_unless($resolvedClinicId, 404, __('mobile.backend.store.choose_active_clinic'));
        abort_if($patient && (int) $patient->clinic_id !== (int) $resolvedClinicId, 403, __('mobile.backend.store.store_unavailable_workspace'));

        $clinic = Clinic::whereKey($resolvedClinicId)->where('status', 'active')->first();
        abort_unless($clinic, 404, __('mobile.backend.store.no_active_clinic'));

        app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);

        return $clinic;
    }

    /** @return array<int, array<string, mixed>> */
    public function getClinicProducts(?int $clinicId = null, ?string $search = null): array
    {
        $clinic = $this->resolveClinic($clinicId);

        if (! \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('clinic_store_products')) {
            return [];
        }

        $query = StoreProduct::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('is_visible', true);

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $query->searchLocalized($term, ['name', 'category', 'description']);
        }

        return $query->orderBy('name')->get()
            ->map(fn (StoreProduct $product) => $this->formatProduct($product))
            ->values()->all();
    }

    public function getCatalogData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        session(['active_clinic_id' => $clinic->id]);
        $search = request()->query('search') ?? request()->query('q');
        $products = $this->getClinicProducts($clinic->id, is_string($search) ? $search : null);
        $categories = collect($products)->pluck('category')->unique()->values()->all();
        array_unshift($categories, __('mobile.backend.common.all_count', ['count' => count($products)]));

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic->localized('name'),
            'doctor_name' => $clinic->localized('doctor_name') ?: __('mobile.backend.common.clinic_doctor_fallback'),
            'cart_count' => collect($this->getCartItems((int) $clinic->id))->sum('quantity'),
            'categories' => $categories,
            'products' => $products,
        ];
    }

    public function getProductDetailData(int $id = 0, ?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        if (! \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('clinic_store_products')) {
            abort(404, __('mobile.backend.store.product_not_found'));
        }
        $product = StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_visible', true)->find($id);
        abort_unless($product, 404, __('mobile.backend.store.product_not_found'));
        $formatted = $this->formatProduct($product);
        $patient = $this->currentPatient();
        $reviews = collect();
        if (\Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('clinic_store_reviews')) {
            $reviews = StoreReview::query()->where('clinic_id', $clinic->id)->where('product_id', $product->id)
                ->where('is_published', true)->latest()->limit(10)->get();
        }

        return array_merge($formatted, [
            'clinic' => $clinic,
            'clinic_name' => $clinic->localized('name'),
            'doctor_name' => $clinic->localized('doctor_name') ?: __('mobile.backend.common.clinic_doctor_fallback'),
            'is_favorite' => $patient && \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('clinic_store_favorites') && StoreFavorite::where('clinic_id', $clinic->id)->where('patient_id', $patient->id)->where('product_id', $product->id)->exists(),
            'reviews' => $reviews->map(fn (StoreReview $review) => [
                'rating' => $review->rating,
                'comment' => $review->comment,
                'date' => $review->created_at?->translatedFormat('d F Y'),
            ])->all(),
            'can_review' => $patient && \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('clinic_store_order_items') && StoreOrderItem::query()->where('product_id', $product->id)
                ->whereHas('order', fn ($query) => $query->where('patient_id', $patient->id)->where('clinic_id', $clinic->id)->where('status', 'delivered'))->exists(),
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getCartItems(int $clinicId): array
    {
        $cart = session()->get($this->sessionKey('cart', $clinicId), []);
        if (! is_array($cart) || $cart === [] || ! \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('clinic_store_products')) {
            return [];
        }

        return StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinicId)->where('is_visible', true)->whereIn('id', array_keys($cart))->get()
            ->map(fn (StoreProduct $product) => [
                'id' => $product->id,
                'name' => $product->localized('name'),
                'price' => (float) $product->price,
                'quantity' => min(20, max(1, (int) ($cart[$product->id] ?? 1))),
                'available_stock' => (int) $product->stock,
                'image' => $product->image,
            ])->filter(fn ($item) => $item['quantity'] > 0)->values()->all();
    }

    public function addToCart(int $productId, int $quantity, ?int $clinicId = null): void
    {
        $clinic = $this->resolveClinic($clinicId);
        $product = StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_visible', true)->find($productId);
        abort_unless($product && $product->stock > 0, 404, __('mobile.backend.store.product_unavailable_or_out_of_stock'));

        $key = $this->sessionKey('cart', (int) $clinic->id);
        $cart = session()->get($key, []);
        $cart[$productId] = min((int) $product->stock, 20, max(1, (int) ($cart[$productId] ?? 0) + $quantity));
        session()->put($key, $cart);
    }

    public function updateCartItem(int $productId, int $quantity, ?int $clinicId = null): void
    {
        $clinic = $this->resolveClinic($clinicId);
        $key = $this->sessionKey('cart', (int) $clinic->id);
        $cart = session()->get($key, []);
        if ($quantity <= 0) {
            unset($cart[$productId]);
        } else {
            $product = StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_visible', true)->find($productId);
            abort_unless($product && $product->stock > 0, 404, __('mobile.backend.store.product_unavailable'));
            $cart[$productId] = min((int) $product->stock, 20, max(1, $quantity));
        }
        session()->put($key, $cart);
    }

    public function getCartCheckoutData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $items = $this->getCartItems((int) $clinic->id);
        $subtotal = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $patient = $this->currentPatient();
        $notes = is_array($patient?->notes) ? $patient->notes : [];

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic->localized('name'),
            'doctor_name' => $clinic->localized('doctor_name') ?: __('mobile.backend.common.clinic_doctor_fallback'),
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => 0,
            'discount' => 0,
            'total' => $subtotal,
            'delivery_address' => $notes['address'] ?? $notes['city'] ?? '',
            'customer_name' => $patient?->name ?? '',
            'customer_phone' => $patient?->phone ?? '',
        ];
    }

    public function createOrder(array $data, ?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $patient = $this->currentPatient();
        abort_unless($patient, 401, __('mobile.backend.store.login_to_order'));
        abort_unless((int) $patient->clinic_id === (int) $clinic->id, 403, __('mobile.backend.store.cannot_order_other_clinic'));
        $cartData = $this->getCartCheckoutData((int) $clinic->id);
        abort_if(empty($cartData['items']), 422, __('mobile.backend.store.cart_empty'));

        $order = DB::transaction(function () use ($clinic, $patient, $data, $cartData) {
            $subtotal = 0.0;
            $locked = [];
            foreach ($cartData['items'] as $item) {
                $product = StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_visible', true)->whereKey($item['id'])->lockForUpdate()->first();
                abort_unless($product && $product->stock >= $item['quantity'], 422, __('mobile.backend.store.stock_changed'));
                $locked[] = [$product, $item['quantity']];
                $subtotal += (float) $product->price * $item['quantity'];
            }

            $order = StoreOrder::create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'order_number' => $this->newOrderNumber((int) $clinic->id),
                'customer_name' => trim((string) $data['customer_name']),
                'customer_phone' => trim((string) $data['customer_phone']),
                'delivery_address' => trim((string) $data['delivery_address']),
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
                'subtotal' => $subtotal,
                'shipping' => 0,
                'total' => $subtotal,
                'payment_method' => 'cash_on_delivery',
                'payment_status' => 'unpaid',
                'status' => 'pending',
            ]);

            foreach ($locked as [$product, $quantity]) {
                $order->items()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_name_en' => $product->name_en,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'line_total' => (float) $product->price * $quantity,
                ]);
                $product->decrement('stock', $quantity);
            }

            return $order->load('items');
        });

        session()->forget($this->sessionKey('cart', (int) $clinic->id));

        try {
            $pushService = class_exists(\Modules\Notification\Services\PushNotificationService::class)
                ? app(\Modules\Notification\Services\PushNotificationService::class)
                : (class_exists(\App\Services\PushNotificationService::class) ? app(\App\Services\PushNotificationService::class) : null);
            if ($pushService && method_exists($pushService, 'notifyNewStoreOrder')) {
                $pushService->notifyNewStoreOrder($order);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[ClinicStoreService] Failed notifying new store order: '.$e->getMessage());
        }

        return $this->formatOrder($order, $clinic);
    }

    public function cancelOrder(string|int $orderId, ?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $patient = $this->currentPatient();
        abort_unless($patient, 401, __('mobile.backend.store.login_to_cancel_order'));
        abort_unless((int) $patient->clinic_id === (int) $clinic->id, 403, __('mobile.backend.store.cannot_cancel_other_clinic_order'));

        if (! \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('clinic_store_orders')) {
            abort(404, __('mobile.backend.store.order_not_found'));
        }

        $order = DB::transaction(function () use ($clinic, $patient, $orderId) {
            $order = StoreOrder::withoutGlobalScopes()->with('items')
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id)
                ->where(function ($query) use ($orderId) {
                    $query->where('order_number', (string) $orderId)
                        ->orWhere('id', is_numeric($orderId) ? (int) $orderId : 0);
                })
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404, __('mobile.backend.store.order_not_found_or_unauthorized'));

            if ($order->status !== 'pending') {
                abort(422, __('mobile.backend.store.order_cannot_cancel_status'));
            }

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    StoreProduct::withoutGlobalScopes()
                        ->where('clinic_id', $clinic->id)
                        ->whereKey($item->product_id)
                        ->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled']);

            return $order->fresh('items');
        });

        return $this->formatOrder($order, $clinic);
    }

    public function getOrderTrackingData(?int $clinicId = null, ?string $orderId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $patient = $this->currentPatient();
        if (! $patient || ! $orderId) {
            return [];
        }
        $order = StoreOrder::with('items')
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->where(function ($query) use ($orderId) {
                $query->where('order_number', $orderId)
                    ->orWhere('id', is_numeric($orderId) ? (int) $orderId : 0);
            })
            ->first();

        return $order ? $this->formatOrder($order, $clinic) : [];
    }

    public function getOrdersHistoryData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $patient = $this->currentPatient();
        $orders = $patient
            ? StoreOrder::with('items')->where('clinic_id', $clinic->id)->where('patient_id', $patient->id)->latest()->get()
                ->map(fn (StoreOrder $order) => $this->formatOrder($order, $clinic))->all()
            : [];

        return ['clinic' => $clinic, 'clinic_name' => $clinic->localized('name'), 'doctor_name' => $clinic->localized('doctor_name') ?: __('mobile.backend.common.clinic_doctor_fallback'), 'orders' => $orders];
    }

    public function getWishlistReviewsData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $patient = $this->currentPatient();
        if (! $patient) {
            return ['clinic' => $clinic, 'clinic_name' => $clinic->localized('name'), 'doctor_name' => $clinic->localized('doctor_name') ?: __('mobile.backend.common.clinic_doctor_fallback'), 'wishlist' => [], 'my_reviews' => []];
        }
        $wishlist = StoreFavorite::where('clinic_id', $clinic->id)->where('patient_id', $patient->id)->get()
            ->map(fn (StoreFavorite $favorite) => $favorite->product()->where('is_visible', true)->first())
            ->filter()->map(fn (StoreProduct $product) => $this->formatProduct($product))->values()->all();
        $reviews = StoreReview::with('product')->where('clinic_id', $clinic->id)->where('patient_id', $patient->id)->latest()->get()
            ->map(fn (StoreReview $review) => [
                'product_id' => $review->product_id,
                'product_name' => $review->product?->localized('name') ?? __('mobile.backend.store.deleted_product'),
                'rating' => $review->rating,
                'comment' => $review->comment,
                'date' => $review->created_at?->translatedFormat('d F Y'),
            ])->all();

        return ['clinic' => $clinic, 'clinic_name' => $clinic->localized('name'), 'doctor_name' => $clinic->localized('doctor_name') ?: __('mobile.backend.common.clinic_doctor_fallback'), 'wishlist' => $wishlist, 'my_reviews' => $reviews];
    }

    public function toggleFavorite(int $productId, ?int $clinicId = null): bool
    {
        $clinic = $this->resolveClinic($clinicId);
        $patient = $this->currentPatient();
        abort_unless($patient, 401, __('mobile.backend.store.login_to_save_products'));
        abort_unless(StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_visible', true)->whereKey($productId)->exists(), 404, __('mobile.backend.store.product_not_found'));
        $favorite = StoreFavorite::where('clinic_id', $clinic->id)->where('patient_id', $patient->id)->where('product_id', $productId)->first();
        if ($favorite) {
            $favorite->delete();

            return false;
        }
        StoreFavorite::create(['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'product_id' => $productId]);

        return true;
    }

    public function saveReview(int $productId, int $rating, ?string $comment, ?int $clinicId = null): void
    {
        $clinic = $this->resolveClinic($clinicId);
        $patient = $this->currentPatient();
        abort_unless($patient, 401, __('mobile.backend.store.login_to_review'));
        $product = StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_visible', true)->findOrFail($productId);
        $purchased = StoreOrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($query) => $query->where('clinic_id', $clinic->id)->where('patient_id', $patient->id)->where('status', 'delivered'))
            ->exists();
        abort_unless($purchased, 403, __('mobile.backend.store.review_after_delivery'));
        StoreReview::updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'product_id' => $product->id],
            ['rating' => $rating, 'comment' => $comment, 'is_published' => true]
        );
    }

    private function formatProduct(StoreProduct $product): array
    {
        $reviewQuery = StoreReview::where('clinic_id', $product->clinic_id)->where('product_id', $product->id)->where('is_published', true);
        $count = (clone $reviewQuery)->count();
        $rating = $count ? round((float) (clone $reviewQuery)->avg('rating'), 1) : null;

        $features = $product->localized('features');

        return [
            'id' => (int) $product->id,
            'name' => $product->localized('name'),
            'category' => $product->localized('category'),
            'description' => $product->localized('description'),
            'price' => __('mobile.backend.common.egp_amount', ['amount' => number_format((float) $product->price, 2, '.', '')]),
            'price_num' => (float) $product->price,
            'original_price' => null,
            'rating' => $rating,
            'reviews_count' => $count,
            'image' => $this->resolveProductImage($product),
            'doctor_recommended' => false,
            'doctor_recommendation' => null,
            'in_stock' => (int) $product->stock > 0,
            'stock' => (int) $product->stock,
            'features' => is_array($features) ? $features : [],
        ];
    }

    private function resolveProductImage(StoreProduct $product): string
    {
        if (! empty($product->image)) {
            return $product->image;
        }

        $name = mb_strtolower($product->name ?? '');
        $category = mb_strtolower($product->category ?? '');

        if (str_contains($name, 'حرارة') || str_contains($name, 'ميزان')) {
            return '/images/store/thermometer.svg';
        }
        if (str_contains($name, 'سكر') || str_contains($name, 'جلوكوز')) {
            return '/images/store/glucose-meter.svg';
        }
        if (str_contains($name, 'استنشاق') || str_contains($name, 'نيبولايزر') || str_contains($name, 'بخار')) {
            return '/images/store/nebulizer.svg';
        }
        if (str_contains($name, 'أكسجين') || str_contains($name, 'نبض') || str_contains($name, 'أوكسيميتر')) {
            return '/images/store/pulse-oximeter.svg';
        }
        if (str_contains($name, 'ضغط')) {
            return '/images/store/blood-pressure.svg';
        }
        if (str_contains($name, 'بشرة') || str_contains($name, 'ترطيب') || str_contains($category, 'بشرة') || str_contains($category, 'جلدية')) {
            return '/images/store/skin-care.svg';
        }
        if (str_contains($name, 'طفل') || str_contains($name, 'رضيع') || str_contains($category, 'أطفال') || str_contains($category, 'أم')) {
            return '/images/store/baby-care.svg';
        }
        if (str_contains($name, 'إسعافات') || str_contains($name, 'حقيبة') || str_contains($category, 'مستلزمات')) {
            return '/images/store/first-aid.svg';
        }
        if (str_contains($name, 'فيتامين') || str_contains($category, 'مكملات')) {
            return '/images/store/vitamins.svg';
        }
        if (str_contains($name, 'جهاز')) {
            return '/images/store/blood-pressure.svg';
        }

        return '/images/store/medical-supplies.svg';
    }

    private function formatOrder(StoreOrder $order, Clinic $clinic): array
    {
        $order->loadMissing(['items.product']);

        $status = [
            'pending' => __('mobile.backend.store.status_pending'),
            'confirmed' => __('mobile.backend.store.status_confirmed'),
            'preparing' => __('mobile.backend.store.status_preparing'),
            'shipping' => __('mobile.backend.store.status_shipping'),
            'delivered' => __('mobile.backend.store.status_delivered'),
            'cancelled' => __('mobile.backend.store.status_cancelled'),
        ][$order->status] ?? __('mobile.backend.store.status_unknown');
        $steps = [
            ['title' => __('mobile.backend.store.step_received'), 'time' => $order->created_at?->format('h:i A'), 'done' => true, 'current' => $order->status === 'pending'],
            ['title' => __('mobile.backend.store.step_confirmed_preparing'), 'time' => null, 'done' => in_array($order->status, ['confirmed', 'preparing', 'shipping', 'delivered'], true), 'current' => in_array($order->status, ['confirmed', 'preparing'], true)],
            ['title' => __('mobile.backend.store.step_out_for_delivery'), 'time' => null, 'done' => in_array($order->status, ['shipping', 'delivered'], true), 'current' => $order->status === 'shipping'],
            ['title' => __('mobile.backend.store.step_delivered'), 'time' => null, 'done' => $order->status === 'delivered', 'current' => false],
        ];
        if ($order->status === 'cancelled') {
            $steps[] = ['title' => __('mobile.backend.store.step_cancelled'), 'time' => $order->updated_at?->format('h:i A'), 'done' => true, 'current' => true];
        }

        return [
            'id' => $order->order_number,
            'order_id' => $order->order_number,
            'clinic' => $clinic,
            'clinic_id' => $clinic->id,
            'clinic_name' => $clinic->localized('name'),
            'doctor_name' => $clinic->localized('doctor_name') ?: __('mobile.backend.common.clinic_doctor_fallback'),
            'date' => $order->created_at?->translatedFormat('d F Y'),
            'created_at' => $order->created_at?->toDateTimeString(),
            'items_count' => $order->items->sum('quantity'),
            'items' => $order->items->map(fn (StoreOrderItem $item) => ['id' => $item->product_id, 'name' => $item->localized('product_name'), 'price' => (float) $item->unit_price, 'quantity' => $item->quantity, 'image' => $item->product?->image])->all(),
            'total' => __('mobile.backend.common.egp_amount', ['amount' => number_format((float) $order->total, 2)]),
            'total_num' => (float) $order->total,
            'subtotal' => (float) $order->subtotal,
            'status' => $status,
            'status_key' => $order->status,
            'status_class' => $order->status === 'delivered' ? 'bg-emerald-500/10 text-emerald-700' : 'bg-amber-500/10 text-amber-700',
            'estimated_delivery' => null,
            'courier_name' => null,
            'courier_phone' => null,
            'delivery_address' => $order->delivery_address,
            'notes' => $order->notes,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'payment_method' => __('mobile.backend.store.payment_cod'),
            'payment_status' => $order->payment_status,
            'steps' => $steps,
        ];
    }

    private function newOrderNumber(int $clinicId): string
    {
        do {
            $number = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (StoreOrder::where('clinic_id', $clinicId)->where('order_number', $number)->exists());

        return $number;
    }

    private function sessionKey(string $bucket, int $clinicId): string
    {
        $patientId = $this->currentPatient()?->id;
        $owner = $patientId ? 'patient_'.$patientId : 'guest_'.session()->getId();

        return 'mobile_store_'.$bucket.'_'.$owner.'_'.$clinicId;
    }

    private function currentPatient(): mixed
    {
        $patient = auth('patient')->user();
        if (! $patient) {
            $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request());
        }
        if (! $patient && request()->user()) {
            $user = request()->user();
            if ($user instanceof \Modules\Patient\Models\Patient || $user instanceof \App\Models\Patient) {
                $patient = $user;
            }
        }

        return $patient;
    }
}

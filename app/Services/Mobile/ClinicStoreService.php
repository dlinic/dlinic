<?php

namespace App\Services\Mobile;

class ClinicStoreService
{
    /**
     * Get Store Catalog Data
     */
    public function getCatalogData(): array
    {
        return [
            'cart_count' => 2,
            'categories' => ['الكل (18)', 'أجهزة ضغط وقلب', 'مكملات غذائية', 'جوارب ودعامات', 'أجهزة سكر'],
            'products' => [
                [
                    'id' => 101,
                    'name' => 'جهاز ضغط رقمي ذكي Omron M3 Comfort',
                    'category' => 'أجهزة ضغط وقلب',
                    'price' => '1,850 ج.م',
                    'original_price' => '2,100 ج.م',
                    'rating' => 4.9,
                    'reviews_count' => 124,
                    'image' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=300&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                ],
                [
                    'id' => 102,
                    'name' => 'أوميجا 3 نقي بتركيز عالي Triple Strength Omega-3',
                    'category' => 'مكملات غذائية',
                    'price' => '650 ج.م',
                    'original_price' => '750 ج.م',
                    'rating' => 4.8,
                    'reviews_count' => 88,
                    'image' => 'https://images.unsplash.com/photo-1550572017-ed200f545dec?w=300&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                ],
                [
                    'id' => 103,
                    'name' => 'جوارب ضاغطة طبية لتنشيط الدورة الدموية (فوق الركبة)',
                    'category' => 'جوارب ودعامات',
                    'price' => '420 ج.م',
                    'original_price' => '490 ج.م',
                    'rating' => 4.7,
                    'reviews_count' => 65,
                    'image' => 'https://images.unsplash.com/photo-1584017911766-d451b3d0e843?w=300&auto=format&fit=crop&q=80',
                    'doctor_recommended' => false,
                    'in_stock' => true,
                ],
                [
                    'id' => 104,
                    'name' => 'جهاز قياس السكر بالدم الذكي Accu-Chek Instant',
                    'category' => 'أجهزة سكر',
                    'price' => '890 ج.م',
                    'original_price' => '980 ج.م',
                    'rating' => 4.9,
                    'reviews_count' => 142,
                    'image' => 'https://images.unsplash.com/photo-1631549916768-4119b2e5f926?w=300&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                ],
            ],
        ];
    }

    /**
     * Get Product Details Data
     */
    public function getProductDetailData(int $id = 101): array
    {
        return [
            'id' => 101,
            'name' => 'جهاز ضغط رقمي ذكي Omron M3 Comfort',
            'category' => 'أجهزة ضغط وقلب',
            'price' => '1,850 ج.م',
            'original_price' => '2,100 ج.م',
            'rating' => 4.9,
            'reviews_count' => 124,
            'image' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=500&auto=format&fit=crop&q=80',
            'doctor_recommendation' => 'موصى به رسمياً من د. أحمد خليل لمتابعة ضغط الدم المنزلي بدقة تصل لـ 99.8% وتقنية Intelli Wrap Cuff.',
            'features' => [
                'كفة ذكية 360 درجة تضمن دقة القياس في أي وضعية للذراع',
                'كاشف اضطراب نبضات القلب والرجفان الأذيني المبكر',
                'ذاكرة تتسع لـ 60 قراءة لمستخدمين مع حساب المتوسط الأسبوعي',
                'ضمان رسمي لمدة 3 سنوات معتمد من الوكيل والعيادة',
            ],
        ];
    }

    /**
     * Get Store Cart & Checkout Data
     */
    public function getCartCheckoutData(): array
    {
        return [
            'items' => [
                [
                    'id' => 101,
                    'name' => 'جهاز ضغط Omron M3 Comfort',
                    'price' => 1850,
                    'quantity' => 1,
                    'image' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=120&auto=format&fit=crop&q=80',
                ],
                [
                    'id' => 102,
                    'name' => 'أوميجا 3 نقي Triple Strength',
                    'price' => 650,
                    'quantity' => 1,
                    'image' => 'https://images.unsplash.com/photo-1550572017-ed200f545dec?w=120&auto=format&fit=crop&q=80',
                ],
            ],
            'subtotal' => 2500,
            'shipping' => 50,
            'discount' => 100,
            'total' => 2450,
            'delivery_address' => 'القاهرة، المعادي، شارع النصر، عمارة 14 الدور 3',
        ];
    }

    /**
     * Get Store Order Tracking Data
     */
    public function getOrderTrackingData(): array
    {
        return [
            'order_id' => 'ORD-2026-9482',
            'status' => 'خرج مع مندوب الشحن',
            'estimated_delivery' => 'اليوم بين 02:00 م - 05:00 م',
            'courier_name' => 'كابتن محمود رضا (شركة بوسطة)',
            'courier_phone' => '01098765432',
            'steps' => [
                ['title' => 'تم استلام وتأكيد الطلب', 'time' => 'أمس 08:30 م', 'done' => true],
                ['title' => 'تم التجهيز والتغليف من صيدلية العيادة', 'time' => 'اليوم 09:15 ص', 'done' => true],
                ['title' => 'خرج مع مندوب التوصيل في الطريق إليك', 'time' => 'اليوم 11:30 ص', 'done' => true, 'current' => true],
                ['title' => 'تم التسليم بنجاح واستلام الفاتورة', 'time' => 'متوقع قريباً', 'done' => false],
            ],
        ];
    }

    /**
     * Get Orders History Data
     */
    public function getOrdersHistoryData(): array
    {
        return [
            'orders' => [
                [
                    'id' => 'ORD-2026-9482',
                    'date' => 'اليوم - 01 سبتمبر 2026',
                    'items_count' => 2,
                    'total' => '2,450 ج.م',
                    'status' => 'جاري التوصيل',
                    'status_class' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                ],
                [
                    'id' => 'ORD-2026-7210',
                    'date' => '14 أغسطس 2026',
                    'items_count' => 1,
                    'total' => '420 ج.م',
                    'status' => 'تم التسليم بنجاح',
                    'status_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                ],
            ],
        ];
    }

    /**
     * Get Wishlist & Reviews Data
     */
    public function getWishlistReviewsData(): array
    {
        return [
            'wishlist' => [
                [
                    'id' => 104,
                    'name' => 'جهاز قياس السكر بالدم الذكي Accu-Chek',
                    'price' => '890 ج.م',
                    'image' => 'https://images.unsplash.com/photo-1631549916768-4119b2e5f926?w=200&auto=format&fit=crop&q=80',
                ],
            ],
            'my_reviews' => [
                [
                    'product_name' => 'جوارب ضاغطة طبية لتنشيط الدورة الدموية',
                    'rating' => 5,
                    'comment' => 'ممتازة جداً ومريحة أثناء الوقوف لفترات طويلة بنصيحة د. أحمد.',
                    'date' => '18 أغسطس 2026',
                ],
            ],
        ];
    }
}

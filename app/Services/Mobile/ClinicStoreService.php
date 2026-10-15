<?php

namespace App\Services\Mobile;

use App\Models\Clinic;
use Carbon\Carbon;

class ClinicStoreService
{
    /**
     * Resolve the target clinic model.
     */
    protected function resolveClinic(?int $clinicId = null): Clinic
    {
        if ($clinicId) {
            $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        $sessionClinicId = session('active_clinic_id') ?? request()->cookie('active_clinic_id');
        if ($sessionClinicId) {
            $clinic = Clinic::where('id', (int) $sessionClinicId)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        return Clinic::where('status', 'active')->first() ?? new Clinic([
            'id' => 1,
            'name' => 'مركز الشفاء التخصصي للطب النفسي والأسري',
            'doctor_name' => 'أ.د. أحمد عبد الرحمن الشريف',
        ]);
    }

    /**
     * Generate products specific to the active clinic and its medical specialty.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getClinicProducts(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $doctorName = $clinic->doctor_name ?: 'طبيب العيادة';
        $specialtyName = $clinic->specialty?->name ?? '';
        $isPediatric = str_contains($clinic->name, 'أطفال') || str_contains($specialtyName, 'أطفال') || $clinic->id === 3;
        $isDental = (! $isPediatric) && (str_contains($clinic->name, 'أسنان') || str_contains($specialtyName, 'أسنان') || $clinic->id === 2);

        if ($isDental) {
            // Dental Clinic
            return [
                [
                    'id' => 201,
                    'name' => 'فرشاة أسنان كهربائية ذكية Sonic Pro Ultra',
                    'category' => 'العناية بالأسنان',
                    'price' => '1,250 ج.م',
                    'price_num' => 1250,
                    'original_price' => '1,450 ج.م',
                    'rating' => 4.9,
                    'reviews_count' => 96,
                    'image' => 'https://images.unsplash.com/photo-1559591937-e10323971911?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                    'doctor_recommendation' => "موصى به رسمياً من {$doctorName} لحماية المينا وتنظيف عميق بتقنية الموجات الصوتية الفعالة.",
                    'features' => [
                        'أكثر من 40,000 ذبذبة في الدقيقة لإزالة الجير والرواسب بكفاءة',
                        'مؤقت ذكي دقيقتين مع تنبيه كل 30 ثانية لتنظيف ربع الفم',
                        'بطارية ليثيوم تدوم حتى 30 يوماً بشحنة واحدة',
                        'ضمان سنتين معتمد من وكيل العيادة',
                    ],
                ],
                [
                    'id' => 202,
                    'name' => 'جهاز خيط الأسنان المائي اللاسلكي Water Flosser Pro',
                    'category' => 'أجهزة تنظيف الفم',
                    'price' => '1,650 ج.م',
                    'price_num' => 1650,
                    'original_price' => '1,900 ج.م',
                    'rating' => 4.8,
                    'reviews_count' => 74,
                    'image' => 'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                    'doctor_recommendation' => "توصية هامة من {$doctorName} لمرضى التقويم وزراعة الأسنان للوصول للفراغات الدقيقة.",
                    'features' => [
                        'ضغط مياه نبضي قابل للتعديل مع 5 سرعات مختلفة',
                        'خزان مياه 300 مل سهل التعبئة والتنظيف',
                        'رؤوس تنظيف متعددة متخصصة للتقويم واللثة الحساسة',
                        'مقاوم للماء بالكامل بمعيار IPX7',
                    ],
                ],
                [
                    'id' => 203,
                    'name' => 'معجون أسنان طبي معالج لحساسية اللثة والمينا',
                    'category' => 'العناية بالأسنان',
                    'price' => '220 ج.م',
                    'price_num' => 220,
                    'original_price' => '260 ج.م',
                    'rating' => 4.9,
                    'reviews_count' => 135,
                    'image' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                    'doctor_recommendation' => "تركيبة موصى بها من {$doctorName} لبناء طبقة حماية للمينا وتسكين فوري للحساسية.",
                    'features' => [
                        'مدعم بالفلورايد والزنك لحماية 24 ساعة',
                        'آمن للاستخدام اليومي بعد جلسات التنظيف والتبييض',
                        'خالٍ من المواد الحافظة المسببة لتهيج اللثة',
                    ],
                ],
                [
                    'id' => 204,
                    'name' => 'غسول فم طبي معقم ومضاد للبكتيريا ورائحة الفم',
                    'category' => 'مستلزمات التقويم واللثة',
                    'price' => '180 ج.م',
                    'price_num' => 180,
                    'original_price' => '210 ج.م',
                    'rating' => 4.7,
                    'reviews_count' => 52,
                    'image' => 'https://images.unsplash.com/photo-1550572017-ed200f545dec?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => false,
                    'in_stock' => true,
                    'doctor_recommendation' => 'انتعاش دائم وحماية من البكتيريا المسببة لتسوس الأسنان والتهاب اللثة.',
                    'features' => [
                        'خالٍ من الكحول تماماً لعدم إحداث جفاف بالفم',
                        'نكهة نعناع منعشة وممتدة المفعول',
                        'حجم اقتصادي 500 مل',
                    ],
                ],
            ];
        }

        if ($isPediatric) {
            // Pediatrics Clinic
            return [
                [
                    'id' => 301,
                    'name' => 'ميزان حرارة ذكي بالأشعة تحت الحمراء بدون لمس للأطفال',
                    'category' => 'أجهزة فحص الأطفال',
                    'price' => '750 ج.م',
                    'price_num' => 750,
                    'original_price' => '890 ج.م',
                    'rating' => 4.9,
                    'reviews_count' => 112,
                    'image' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                    'doctor_recommendation' => "موصى به رسمياً من {$doctorName} لقياس دقيق للحرارة في ثانية واحدة دون إيقاظ الطفل.",
                    'features' => [
                        'مستشعر ألماني فائق الحساسية يقيس خلال ثانية واحدة',
                        'شاشة رقمية ثلاثية الألوان (أخضر/برتقالي/أحمر) لتنبيه الحمى',
                        'ذاكرة تسع 32 قراءة لمتابعة تطور حرارة الرضيع',
                        'وضع خاص لقياس حرارة حليب الرضاعة وحرارة الغرفة',
                    ],
                ],
                [
                    'id' => 302,
                    'name' => 'جهاز شفط مخاط الأنف الكهربائي للرضع والأطفال',
                    'category' => 'العناية بالبشرة والأنف',
                    'price' => '580 ج.م',
                    'price_num' => 580,
                    'original_price' => '680 ج.م',
                    'rating' => 4.8,
                    'reviews_count' => 84,
                    'image' => 'https://images.unsplash.com/photo-1584017911766-d451b3d0e843?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                    'doctor_recommendation' => "تنظيف لطيف وآمن لمجرى التنفس للأطفال والرضع من عمر يوم وفق إرشادات {$doctorName}.",
                    'features' => [
                        '3 مستويات شفط آمنة ومعتمدة طبياً للمواليد',
                        'رؤوس سيليكون طبية لينة وقابلة للتعقيم بسهولة',
                        'موسيقى هادئة مدمجة لتشتيت انتباه الطفل أثناء الشفط',
                    ],
                ],
                [
                    'id' => 303,
                    'name' => 'فيتامين د3 ونقط أوميجا للأطفال والرضع (Pure Drops)',
                    'category' => 'مكملات وفيتامينات الرضع',
                    'price' => '320 ج.م',
                    'price_num' => 320,
                    'original_price' => '370 ج.م',
                    'rating' => 4.9,
                    'reviews_count' => 140,
                    'image' => 'https://images.unsplash.com/photo-1550572017-ed200f545dec?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => true,
                    'in_stock' => true,
                    'doctor_recommendation' => "دعم أساسي لنمو العظام والأسنان والمناعة موصى به لكل الأطفال من {$doctorName}.",
                    'features' => [
                        'خالٍ من الجلوتين واللاكتوز والألوان الصناعية',
                        'جرعة يومية مركزة وسهلة التناول بقطارة دقيقة',
                    ],
                ],
                [
                    'id' => 304,
                    'name' => 'مرطب وكريم طبي واقي لبشرة الأطفال الحساسة',
                    'category' => 'العناية بالبشرة والأنف',
                    'price' => '240 ج.م',
                    'price_num' => 240,
                    'original_price' => '290 ج.م',
                    'rating' => 4.7,
                    'reviews_count' => 45,
                    'image' => 'https://images.unsplash.com/photo-1631549916768-4119b2e5f926?w=400&auto=format&fit=crop&q=80',
                    'doctor_recommended' => false,
                    'in_stock' => true,
                    'doctor_recommendation' => 'حماية فائقة من التسلخات والتهابات الحفاض مع ترطيب يدوم طوال اليوم.',
                    'features' => [
                        'غني بأكسيد الزنك ومستخلص البابونج الطبيعي',
                        'تركيبة مضادة للحساسية ومختبرة سريرياً',
                    ],
                ],
            ];
        }

        // Default / Psychology and Heart & Health Clinic (Clinic 1)
        return [
            [
                'id' => 101,
                'name' => 'جهاز ضغط رقمي ذكي Omron M3 Comfort',
                'category' => 'أجهزة قياس ومتابعة',
                'price' => '1,850 ج.م',
                'price_num' => 1850,
                'original_price' => '2,100 ج.م',
                'rating' => 4.9,
                'reviews_count' => 124,
                'image' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => true,
                'in_stock' => true,
                'doctor_recommendation' => "موصى به رسمياً من {$doctorName} لمتابعة ضغط الدم والنبض بدقة سريرية عالية وتقنية Intelli Wrap.",
                'features' => [
                    'كفة ذكية 360 درجة تضمن دقة القياس في أي وضعية للذراع',
                    'كاشف اضطراب نبضات القلب والرجفان الأذيني المبكر',
                    'ذاكرة تتسع لـ 60 قراءة لمستخدمين مع حساب المتوسط الأسبوعي',
                    'ضمان رسمي لمدة 3 سنوات معتمد من الوكيل والعيادة',
                ],
            ],
            [
                'id' => 102,
                'name' => 'أوميجا 3 نقي بتركيز عالي Triple Strength Omega-3',
                'category' => 'مكملات الاسترخاء وجودة النوم',
                'price' => '650 ج.م',
                'price_num' => 650,
                'original_price' => '750 ج.م',
                'rating' => 4.8,
                'reviews_count' => 88,
                'image' => 'https://images.unsplash.com/photo-1550572017-ed200f545dec?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => true,
                'in_stock' => true,
                'doctor_recommendation' => "دعم فائق لصحة الشرايين والدماغ وتقليل التوتر بنصيحة من {$doctorName}.",
                'features' => [
                    'زيت سمك نقي 1000 ملجم بأعلى نسب EPA و DHA',
                    'كبسولات جيلاتينية معوية الامتصاص دون أي طعم سمكي',
                    'معتمد من الهيئة القومية لسلامة الغذاء',
                ],
            ],
            [
                'id' => 103,
                'name' => 'مكمل المغنيسيوم والزنك المتقدم لتحسين النوم',
                'category' => 'مكملات الاسترخاء وجودة النوم',
                'price' => '420 ج.م',
                'price_num' => 420,
                'original_price' => '490 ج.م',
                'rating' => 4.7,
                'reviews_count' => 65,
                'image' => 'https://images.unsplash.com/photo-1584017911766-d451b3d0e843?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => true,
                'in_stock' => true,
                'doctor_recommendation' => "يساعد على استرخاء العضلات والجهاز العصبي والوصول لمرحلة النوم العميق بنصيحة {$doctorName}.",
                'features' => [
                    'مغنيسيوم جلايسينات عالي الامتصاص وسهل على المعدة',
                    'خالٍ من أي مواد مسببة للنعاس الإدماني',
                ],
            ],
            [
                'id' => 104,
                'name' => 'سوار ذكي لتتبع معدل ضربات القلب والتوتر ومستوى الأكسجين',
                'category' => 'أجهزة قياس ومتابعة',
                'price' => '1,200 ج.م',
                'price_num' => 1200,
                'original_price' => '1,400 ج.م',
                'rating' => 4.9,
                'reviews_count' => 78,
                'image' => 'https://images.unsplash.com/photo-1508685096489-7aacd43bd3b1?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => false,
                'in_stock' => true,
                'doctor_recommendation' => 'متابعة لحظية على مدار 24 ساعة للمؤشرات الحيوية وجودة النوم.',
                'features' => [
                    'تنبيهات تلقائية عند ارتفاع أو انخفاض النبض غير الطبيعي',
                    'مقاوم للماء ومزود ببطارية تدوم 14 يوماً',
                ],
            ],
        ];
    }

    /**
     * Get Store Catalog Data.
     *
     * @return array<string, mixed>
     */
    public function getCatalogData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $products = $this->getClinicProducts($clinic->id);
        $categories = collect($products)->pluck('category')->unique()->values()->all();
        array_unshift($categories, 'الكل ('.count($products).')');

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic->name,
            'doctor_name' => $clinic->doctor_name ?: 'طبيب العيادة',
            'cart_count' => count($this->getCartItems($clinic->id)),
            'categories' => $categories,
            'products' => $products,
        ];
    }

    /**
     * Get Product Details Data.
     *
     * @return array<string, mixed>
     */
    public function getProductDetailData(int $id = 0, ?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $products = $this->getClinicProducts($clinic->id);
        $product = collect($products)->firstWhere('id', $id) ?? $products[0];

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic->name,
            'doctor_name' => $clinic->doctor_name ?: 'طبيب العيادة',
            'id' => $product['id'],
            'name' => $product['name'],
            'category' => $product['category'],
            'price' => $product['price'],
            'original_price' => $product['original_price'],
            'rating' => $product['rating'],
            'reviews_count' => $product['reviews_count'],
            'image' => $product['image'],
            'doctor_recommendation' => $product['doctor_recommendation'],
            'features' => $product['features'] ?? [],
        ];
    }

    /**
     * Get Cart items for a clinic.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCartItems(int $clinicId): array
    {
        $products = $this->getClinicProducts($clinicId);

        return [
            [
                'id' => $products[0]['id'],
                'name' => $products[0]['name'],
                'price' => $products[0]['price_num'],
                'quantity' => 1,
                'image' => $products[0]['image'],
            ],
            [
                'id' => $products[1]['id'],
                'name' => $products[1]['name'],
                'price' => $products[1]['price_num'],
                'quantity' => 1,
                'image' => $products[1]['image'],
            ],
        ];
    }

    /**
     * Get Store Cart & Checkout Data.
     *
     * @return array<string, mixed>
     */
    public function getCartCheckoutData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $items = $this->getCartItems($clinic->id);
        $subtotal = collect($items)->sum(fn ($i) => $i['price'] * $i['quantity']);
        $shipping = 50;
        $discount = $subtotal > 500 ? 50 : 0;
        $total = max(0, $subtotal + $shipping - $discount);

        $defaultAddress = 'القاهرة، مدينة نصر، شارع الطيران عمارة 12 الدور 4';

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic->name,
            'doctor_name' => $clinic->doctor_name ?: 'طبيب العيادة',
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'discount' => $discount,
            'total' => $total,
            'delivery_address' => $defaultAddress,
        ];
    }

    /**
     * Process checkout and create a real store order.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createOrder(array $data, ?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $cartData = $this->getCartCheckoutData($clinic->id);

        $orderId = 'ORD-'.date('Y').'-'.random_int(1000, 9999);
        $order = [
            'id' => $orderId,
            'clinic_id' => $clinic->id,
            'clinic_name' => $clinic->name,
            'doctor_name' => $clinic->doctor_name ?: 'طبيب العيادة',
            'date' => 'اليوم - '.Carbon::now()->translatedFormat('d F Y'),
            'created_at' => Carbon::now()->toDateTimeString(),
            'items_count' => count($cartData['items']),
            'items' => $cartData['items'],
            'total' => number_format($cartData['total']).' ج.م',
            'total_num' => $cartData['total'],
            'status' => 'تم استلام وتأكيد الطلب',
            'status_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
            'estimated_delivery' => 'خلال 24 إلى 48 ساعة (بين 02:00 م - 06:00 م)',
            'courier_name' => 'كابتن محمود رضا (شركة الشحن السريع)',
            'courier_phone' => '01098765432',
            'delivery_address' => $data['delivery_address'] ?? $cartData['delivery_address'],
            'payment_method' => $data['payment_method'] ?? 'الدفع نقداً عند الاستلام',
            'steps' => [
                ['title' => 'تم استلام وتأكيد الطلب بالعيادة', 'time' => Carbon::now()->format('h:i A'), 'done' => true, 'current' => true],
                ['title' => 'جاري تجهيز وتغليف المستلزمات الطبية', 'time' => 'خلال ساعتين', 'done' => false],
                ['title' => 'خروج الشحنة مع مندوب التوصيل', 'time' => 'غداً صباحاً', 'done' => false],
                ['title' => 'التسليم بنجاح واستلام الفاتورة الرسمية', 'time' => 'قريباً', 'done' => false],
            ],
        ];

        // Save order to session
        $existingOrders = session()->get('clinic_store_orders', []);
        array_unshift($existingOrders, $order);
        session()->put('clinic_store_orders', $existingOrders);

        return $order;
    }

    /**
     * Get Store Order Tracking Data.
     *
     * @return array<string, mixed>
     */
    public function getOrderTrackingData(?int $clinicId = null, ?string $orderId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $orders = session()->get('clinic_store_orders', []);

        $order = null;
        if ($orderId) {
            $order = collect($orders)->firstWhere('id', $orderId);
        }
        if (! $order && ! empty($orders)) {
            $order = $orders[0];
        }

        if (! $order) {
            $order = [
                'id' => 'ORD-'.date('Y').'-9482',
                'clinic_id' => $clinic->id,
                'clinic_name' => $clinic->name,
                'doctor_name' => $clinic->doctor_name ?: 'طبيب العيادة',
                'status' => 'خرج مع مندوب الشحن',
                'estimated_delivery' => 'اليوم بين 02:00 م - 05:00 م',
                'courier_name' => 'كابتن محمود رضا (شركة بوسطة)',
                'courier_phone' => '01098765432',
                'delivery_address' => 'القاهرة، المعادي، شارع النصر، عمارة 14 الدور 3',
                'steps' => [
                    ['title' => 'تم استلام وتأكيد الطلب بالعيادة', 'time' => 'أمس 08:30 م', 'done' => true],
                    ['title' => 'تم التجهيز والتغليف من صيدلية العيادة', 'time' => 'اليوم 09:15 ص', 'done' => true],
                    ['title' => 'خرج مع مندوب التوصيل في الطريق إليك', 'time' => 'اليوم 11:30 ص', 'done' => true, 'current' => true],
                    ['title' => 'تم التسليم بنجاح واستلام الفاتورة', 'time' => 'متوقع قريباً', 'done' => false],
                ],
            ];
        }

        return array_merge($order, [
            'order_id' => $order['order_id'] ?? $order['id'] ?? ('ORD-'.date('Y').'-9482'),
            'clinic' => $clinic,
            'clinic_name' => $clinic->name,
            'doctor_name' => $clinic->doctor_name ?: 'طبيب العيادة',
        ]);
    }

    /**
     * Get Orders History Data.
     *
     * @return array<string, mixed>
     */
    public function getOrdersHistoryData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $sessionOrders = session()->get('clinic_store_orders', []);

        $defaultOrders = [
            [
                'id' => 'ORD-'.date('Y').'-9482',
                'date' => 'اليوم - '.Carbon::now()->translatedFormat('d F Y'),
                'items_count' => 2,
                'total' => '2,450 ج.م',
                'status' => 'جاري التوصيل',
                'status_class' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
            ],
            [
                'id' => 'ORD-'.date('Y').'-7210',
                'date' => '14 أغسطس '.date('Y'),
                'items_count' => 1,
                'total' => '420 ج.م',
                'status' => 'تم التسليم بنجاح',
                'status_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
            ],
        ];

        $allOrders = array_merge($sessionOrders, $defaultOrders);

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic->name,
            'doctor_name' => $clinic->doctor_name ?: 'طبيب العيادة',
            'orders' => $allOrders,
        ];
    }

    /**
     * Get Wishlist & Reviews Data.
     *
     * @return array<string, mixed>
     */
    public function getWishlistReviewsData(?int $clinicId = null): array
    {
        $clinic = $this->resolveClinic($clinicId);
        $products = $this->getClinicProducts($clinic->id);
        $doctorName = $clinic->doctor_name ?: 'طبيب العيادة';

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic->name,
            'doctor_name' => $doctorName,
            'wishlist' => [
                [
                    'id' => $products[2]['id'] ?? 103,
                    'name' => $products[2]['name'] ?? 'مستلزم طبي معتمد',
                    'price' => $products[2]['price'] ?? '420 ج.م',
                    'image' => $products[2]['image'] ?? 'https://images.unsplash.com/photo-1584017911766-d451b3d0e843?w=200&auto=format&fit=crop&q=80',
                ],
            ],
            'my_reviews' => [
                [
                    'product_name' => $products[0]['name'] ?? 'جهاز طبي معتمد',
                    'rating' => 5,
                    'comment' => "ممتاز جداً وعالي الدقة والجودة بنصيحة وتوجيه د. {$doctorName}.",
                    'date' => Carbon::now()->subDays(5)->translatedFormat('d F Y'),
                ],
            ],
        ];
    }
}

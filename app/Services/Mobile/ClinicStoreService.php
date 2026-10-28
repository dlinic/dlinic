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
            $products = [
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
        } elseif ($isPediatric) {
            // Pediatrics Clinic
            $products = [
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
        } else {
            // Default / Pediatrics and Child Health Clinic (Clinic 1)
            $products = [
            [
                'id' => 101,
                'name' => 'جهاز نيبولايزر متطور للأطفال فائق الهدوء (Mesh Nebulizer)',
                'category' => 'أجهزة تنفس ورعاية الأطفال',
                'price' => '950 ج.م',
                'price_num' => 950,
                'original_price' => '1,200 ج.م',
                'rating' => 4.9,
                'reviews_count' => 142,
                'image' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => true,
                'in_stock' => true,
                'doctor_recommendation' => "موصى به رسمياً من دكتورة {$doctorName} لجلسات استنشاق هادئة وسريعة للأطفال الرضع وحديثي الولادة.",
                'features' => [
                    'تقنية الميش (Mesh) فائقة الهدوء بدون صوت يزعج الطفل أثناء النوم',
                    'يعمل بالبطارية أو كابل USB خفيف الوزن وسهل التنقل',
                    'يشمل ماسك مخصص للأطفال الرضع وماسك للأطفال الأكبر سناً',
                    'ضمان استبدال لمدة سنتين معتمد من العيادة',
                ],
            ],
            [
                'id' => 102,
                'name' => 'نقط فيتامين د3 للرضع والأطفال (Vitamin D3 Drops)',
                'category' => 'فيتامينات وصحة الرضع',
                'price' => '180 ج.م',
                'price_num' => 180,
                'original_price' => '220 ج.م',
                'rating' => 4.9,
                'reviews_count' => 195,
                'image' => 'https://images.unsplash.com/photo-1550572017-ed200f545dec?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => true,
                'in_stock' => true,
                'doctor_recommendation' => "دعم أساسي لنمو العظام والأسنان وتقوية المناعة بنصيحة من دكتورة {$doctorName}.",
                'features' => [
                    '400 وحدة دولية في كل 4 نقاط لتغطية الاحتياج اليومي للرضيع',
                    'خالٍ تماماً من السكر والألوان والمواد الحافظة الصناعية',
                    'مصنع بأعلى معايير الجودة الصيدلانية السويسرية',
                ],
            ],
            [
                'id' => 103,
                'name' => 'محلول معالجة الجفاف بطعم الفواكه للأطفال (ORS)',
                'category' => 'إسعافات ورعاية النزلات المعوية',
                'price' => '95 ج.م',
                'price_num' => 95,
                'original_price' => '120 ج.م',
                'rating' => 4.8,
                'reviews_count' => 84,
                'image' => 'https://images.unsplash.com/photo-1584017911766-d451b3d0e843?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => true,
                'in_stock' => true,
                'doctor_recommendation' => "أهم إسعاف أولي لحماية الطفل من مضاعفات الجفاف أثناء نزلات الإسهال والقيء بتوصية {$doctorName}.",
                'features' => [
                    'تركيبة متوازنة معتمدة من منظمة الصحة العالمية لتعويض الأملاح',
                    'مقبول جداً للأطفال بنكهة التفاح الطبيعية',
                ],
            ],
            [
                'id' => 104,
                'name' => 'مقياس حرارة رقمي بالأشعة تحت الحمراء للجبهة والأذن',
                'category' => 'أجهزة تنفس ورعاية الأطفال',
                'price' => '550 ج.م',
                'price_num' => 550,
                'original_price' => '690 ج.م',
                'rating' => 4.9,
                'reviews_count' => 110,
                'image' => 'https://images.unsplash.com/photo-1508685096489-7aacd43bd3b1?w=400&auto=format&fit=crop&q=80',
                'doctor_recommended' => true,
                'in_stock' => true,
                'doctor_recommendation' => "قياس فوري دقيق لدرجة حرارة الرضيع دون إزعاجه أثناء النوم.",
                'features' => [
                    'قراءة سريعة في ثانية واحدة بدقة طبية عالية',
                    'شاشة بإضاءة خلفية وتنبيه ملون في حالة الحمى',
                    'ذاكرة تسع لـ 32 قراءة لمتابعة مسار الحرارة',
                ],
                'doctor_recommendation' => 'متابعة لحظية على مدار 24 ساعة للمؤشرات الحيوية وجودة النوم.',
                'features' => [
                    'تنبيهات تلقائية عند ارتفاع أو انخفاض النبض غير الطبيعي',
                    'مقاوم للماء ومزود ببطارية تدوم 14 يوماً',
                ],
            ],
        ];
    }

    // Merge custom products and updates from Doctor Admin Hub if any exist
        if (class_exists(\App\Services\Mobile\DoctorAdminHubService::class)) {
            try {
                $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
                $storageKey = $isPediatric ? 'store_products_data_ped' : ($isDental ? 'store_products_data_dental' : 'store_products_data_general');
                $adminData = $hubService->getClinicState($storageKey);

                if (! empty($adminData['products'])) {
                    foreach ($adminData['products'] as $adminProd) {
                        $adminNameLower = mb_strtolower(trim($adminProd['name'] ?? ''));

                        // Check visibility toggle
                        if (isset($adminProd['is_visible']) && ! $adminProd['is_visible']) {
                            $products = array_values(array_filter($products, function ($p) use ($adminNameLower, $adminProd) {
                                return mb_strtolower(trim($p['name'])) !== $adminNameLower && (string) ($p['id'] ?? '') !== (string) ($adminProd['id'] ?? '');
                            }));
                            continue;
                        }

                        // Check if existing product price/stock was updated
                        $alreadyExists = false;
                        foreach ($products as &$p) {
                            if (mb_strtolower(trim($p['name'])) === $adminNameLower) {
                                $alreadyExists = true;
                                if (! empty($adminProd['price'])) {
                                    $p['price'] = $adminProd['price'];
                                    $clean = (float) preg_replace('/[^\d.]/', '', $adminProd['price']);
                                    if ($clean > 0) {
                                        $p['price_num'] = $clean;
                                    }
                                }
                                if (isset($adminProd['stock'])) {
                                    $p['in_stock'] = (int) $adminProd['stock'] > 0;
                                }
                                break;
                            }
                        }

                        // Newly created product by doctor
                        if (! $alreadyExists && ! empty($adminProd['name'])) {
                            $cleanPrice = (float) preg_replace('/[^\d.]/', '', $adminProd['price'] ?? '150');
                            $products[] = [
                                'id' => 400 + (int) ($adminProd['id'] ?? count($products)),
                                'name' => $adminProd['name'],
                                'category' => $adminProd['category'] ?? 'مستلزمات عامة',
                                'price' => $adminProd['price'] ?? '150 ج.م',
                                'price_num' => $cleanPrice ?: 150,
                                'original_price' => number_format(($cleanPrice ?: 150) * 1.25).' ج.م',
                                'rating' => 5.0,
                                'reviews_count' => 18,
                                'image' => $adminProd['image'] ?? 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=400&auto=format&fit=crop&q=80',
                                'doctor_recommended' => true,
                                'in_stock' => ((int) ($adminProd['stock'] ?? 10)) > 0,
                                'doctor_recommendation' => "موصى به رسمياً من {$doctorName} للاستخدام المنزلي المعتمد.",
                                'features' => [
                                    'معتمد وموثق من الطاقم الطبي للعيادة',
                                    'مواصفات قياسية وضمان استبدال معتمد',
                                ],
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        return $products;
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
        session(['active_clinic_id' => $clinic->id]);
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

        // Sync with Doctor Hub Admin Orders
        if (class_exists(\App\Services\Mobile\DoctorAdminHubService::class)) {
            try {
                $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
                $caps = $hubService->getClinicCapabilities();
                $slug = $caps['is_pediatric'] ? 'ped' : ($caps['specialty_slug'] ?: 'general');
                $storageKey = 'store_orders_data_' . $slug;

                $adminOrdersData = $hubService->getClinicState($storageKey, [
                    'pending_orders' => 0,
                    'orders' => [],
                ]);

                $user = auth('patient')->user() ?? auth()->user();
                $customer = $user?->name ?? ($data['customer_name'] ?? 'مريض العيادة');
                $itemsDesc = collect($cartData['items'])->pluck('name')->join(' + ');

                $newAdminOrder = [
                    'id' => $orderId,
                    'customer' => $customer,
                    'items' => $itemsDesc ?: 'مستلزمات طبية معتمدة',
                    'total' => $order['total'],
                    'status' => 'قيد التجهيز',
                    'status_key' => 'preparing',
                    'address' => $order['delivery_address'],
                    'created_at' => Carbon::now()->toDateTimeString(),
                ];

                array_unshift($adminOrdersData['orders'], $newAdminOrder);
                $adminOrdersData['pending_orders'] = ($adminOrdersData['pending_orders'] ?? 0) + 1;
                $hubService->setClinicState($storageKey, $adminOrdersData);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Doctor hub store order sync failed: ' . $e->getMessage());
            }
        }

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

        // Sync status if doctor updated in Doctor Admin Hub
        if (class_exists(\App\Services\Mobile\DoctorAdminHubService::class)) {
            try {
                $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
                $caps = $hubService->getClinicCapabilities();
                $slug = $caps['is_pediatric'] ? 'ped' : ($caps['specialty_slug'] ?: 'general');
                $adminOrders = $hubService->getClinicState('store_orders_data_' . $slug, [])['orders'] ?? [];

                $adminMatch = collect($adminOrders)->firstWhere('id', $order['id'] ?? $orderId);
                if ($adminMatch && ! empty($adminMatch['status'])) {
                    $order['status'] = $adminMatch['status'];
                    if (($adminMatch['status_key'] ?? '') === 'shipping') {
                        $order['steps'][0]['done'] = true;
                        $order['steps'][1]['done'] = true;
                        $order['steps'][2]['done'] = true;
                        $order['steps'][2]['current'] = true;
                        $order['steps'][3]['done'] = false;
                    } elseif (($adminMatch['status_key'] ?? '') === 'delivered') {
                        foreach ($order['steps'] as &$st) {
                            $st['done'] = true;
                            $st['current'] = false;
                        }
                    }
                }
            } catch (\Throwable $e) {}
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

        // Sync status if doctor updated in Doctor Admin Hub
        if (class_exists(\App\Services\Mobile\DoctorAdminHubService::class)) {
            try {
                $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
                $caps = $hubService->getClinicCapabilities();
                $slug = $caps['is_pediatric'] ? 'ped' : ($caps['specialty_slug'] ?: 'general');
                $adminOrders = $hubService->getClinicState('store_orders_data_' . $slug, [])['orders'] ?? [];

                foreach ($allOrders as &$ord) {
                    $match = collect($adminOrders)->firstWhere('id', $ord['id']);
                    if ($match && ! empty($match['status'])) {
                        $ord['status'] = $match['status'];
                        $ord['status_class'] = match ($match['status_key'] ?? '') {
                            'delivered' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                            'shipping' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                            'cancelled' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                            default => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                        };
                    }
                }
            } catch (\Throwable $e) {}
        }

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

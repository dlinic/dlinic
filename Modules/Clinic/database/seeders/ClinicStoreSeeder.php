<?php

namespace Modules\Clinic\Database\Seeders;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Modules\Patient\Models\Patient;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Clinic\Models\StoreFavorite;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreOrderItem;
use Modules\Clinic\Models\StoreProduct;
use Modules\Clinic\Models\StoreReview;

class ClinicStoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ensure clinic-store feature exists in features table
        $storeFeature = Feature::updateOrCreate(
            ['key' => 'clinic-store'],
            [
                'name' => 'متجر العيادة والمستلزمات الطبية',
                'description' => 'إتاحة كتالوج المنتجات والمستلزمات الطبية والطلب المباشر من خلال تطبيق المريض.',
                'price' => 350.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        // 2. Fetch all active clinics
        $clinics = Clinic::where('status', 'active')->get();
        if ($clinics->isEmpty()) {
            $clinics = Clinic::all();
        }

        if ($clinics->isEmpty()) {
            $this->command?->warn('No clinics found. Please seed clinics first.');
            return;
        }

        $tenantManager = app(TenantManager::class);

        foreach ($clinics as $clinic) {
            // Switch to tenant DB if tenant database configured
            $hasSwitched = false;
            try {
                if (method_exists($clinic, 'getDatabaseName') && $clinic->getDatabaseName()) {
                    $tenantManager->switchDatabase($clinic->getDatabaseName());
                    $hasSwitched = true;
                }
            } catch (\Throwable $e) {
                // If single-db or tenant database not ready, continue on default connection
            }

            $connection = $hasSwitched && Schema::connection('tenant')->hasTable('clinic_store_products')
                ? 'tenant'
                : DB::getDefaultConnection();

            // Enable clinic-store feature for clinic if clinic_features table exists
            if (Schema::connection($connection)->hasTable('clinic_features')) {
                ClinicFeature::on($connection)->updateOrCreate(
                    ['clinic_id' => $clinic->id, 'feature_id' => $storeFeature->id],
                    [
                        'is_enabled' => true,
                        'price' => 350.00,
                        'enabled_at' => now(),
                        'configured_at' => now(),
                    ]
                );
            } elseif (Schema::hasTable('clinic_features')) {
                ClinicFeature::updateOrCreate(
                    ['clinic_id' => $clinic->id, 'feature_id' => $storeFeature->id],
                    [
                        'is_enabled' => true,
                        'price' => 350.00,
                        'enabled_at' => now(),
                        'configured_at' => now(),
                    ]
                );
            }

            if (! Schema::connection($connection)->hasTable('clinic_store_products')) {
                continue;
            }

            $this->seedProductsForClinic($clinic, $connection);
        }

        // Return to central if switched
        try {
            $tenantManager->switchCentral();
        } catch (\Throwable $e) {
        }

        $this->command?->info('Clinic store products, reviews, and demo orders seeded successfully!');
    }

    /**
     * Seed comprehensive medical products catalogue for a specific clinic.
     */
    private function seedProductsForClinic(Clinic $clinic, string $connection): void
    {
        $productsCatalog = [
            // ─────────────────────────────────────────────────────────────
            // 1. أجهزة طبية منزلية
            // ─────────────────────────────────────────────────────────────
            [
                'name' => 'جهاز قياس ضغط الدم الرقمي الدقيق',
                'category' => 'أجهزة طبية منزلية',
                'price' => 850.00,
                'stock' => 15,
                'image' => '/images/store/blood-pressure.svg',
                'description' => 'جهاز رقمي دقيق لقياس ضغط الدم والنبض مع شاشة LCD مضيئة وذاكرة تتسع لـ 90 قياساً، معتمد طبياً ومناسب للاستخدام المنزلي اليومي.',
                'features' => [
                    'دقة قياس متوافقة مع المعايير الطبية الدولية',
                    'كاف مريح للذراع مناسب لجميع المقاسات (22-42 سم)',
                    'كاشف لاضطراب ضربات القلب غير المنتظمة',
                    'يعمل بالبطاريات مع منفذ شحن Type-C',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'ميزان حرارة إلكتروني بالأشعة تحت الحمراء عن بعد',
                'category' => 'أجهزة طبية منزلية',
                'price' => 380.00,
                'stock' => 25,
                'image' => '/images/store/thermometer.svg',
                'description' => 'ميزان حرارة فوري يعمل بالأشعة تحت الحمراء لقياس درجة الحرارة في ثانية واحدة دون ملامسة، مزود بشاشة ملونة تنبه عند ارتفاع الحرارة.',
                'features' => [
                    'قراءة فورية لدرجة الحرارة خلال ثانية واحدة',
                    'قياس آمن بدون ملامسة على مسافة 1-5 سم',
                    'إنذار مرئي وصوتي فوري عند الحمى',
                    'ذاكرة تحفظ آخر 32 قراءة للحرارة لمتابعة تطور الحالة',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'جهاز استنشاق البخار نيبولايزر للأطفال والبالغين',
                'category' => 'أجهزة طبية منزلية',
                'price' => 680.00,
                'stock' => 12,
                'image' => '/images/store/nebulizer.svg',
                'description' => 'جهاز نيبولايزر صامت وفعال لجلسات استنشاق موسعات الشعب الهوائية ومحاليل التنفس، مناسب للرضع والأطفال وكبار السن.',
                'features' => [
                    'موتور فائق الهدوء ومقاوم للاهتزاز لجلسات مريحة للأطفال',
                    'يشمل قناعين بحجمين للأطفال والبالغين وقطعة فم ومخزن أنابيب',
                    'كفاءة تبخير عالية وجزيئات رذاذ فائقة الدقة (أقل من 3 ميكرون)',
                    'سهل الفك والتعقيم ومصنوع من خامات طبية آمنة',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'جهاز قياس نسبة السكر في الدم المتكامل مع 50 شريطاً',
                'category' => 'أجهزة طبية منزلية',
                'price' => 420.00,
                'stock' => 18,
                'image' => '/images/store/glucose-meter.svg',
                'description' => 'جهاز اختبار مستوى السكر في الدم مع قلم وخز و50 شريط اختبار معقم و50 إبرة وخز، يوفر نتائج دقيقة خلال 5 ثوانٍ بحجم عينة ضئيل.',
                'features' => [
                    'نتيجة فورية دقيقة خلال 5 ثوانٍ فقط',
                    'حجم عينة دم ميكروية ضئيلة جداً (0.6 ميكرولتر)',
                    'حقيبة حمل صلبة مع 50 شريطاً معقماً و50 سن وخز',
                    'تنبيه بمواعيد الفحص ومؤشر انخفاض وارتفاع السكر',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'جهاز قياس نبضات القلب ونسبة الأكسجين بالإصبع',
                'category' => 'أجهزة طبية منزلية',
                'price' => 290.00,
                'stock' => 30,
                'image' => '/images/store/pulse-oximeter.svg',
                'description' => 'مقياس تأكسج النبض الرقمي المحمول مع شاشة OLED متعددة الاتجاهات لعرض SpO2 ونبضات القلب والمنحنى البياني بدقة متناهية.',
                'features' => [
                    'شاشة OLED ملونة بأربعة اتجاهات عرض وسطوع قابل للتعديل',
                    'إيقاف تشغيل تلقائي عند نزع الإصبع لتوفير الطاقة',
                    'إنذار ذكي عند هبوط نسبة الأكسجين عن 90%',
                    'يشمل حبل تعليق قطني وبطاريتين أصليتين',
                ],
                'is_visible' => true,
            ],

            // ─────────────────────────────────────────────────────────────
            // 2. فيتامينات ومكملات غذائية
            // ─────────────────────────────────────────────────────────────
            [
                'name' => 'فيتامين د3 تركيز 5000 وحدة دولية (60 كبسولة)',
                'category' => 'فيتامينات ومكملات غذائية',
                'price' => 220.00,
                'stock' => 40,
                'image' => '/images/store/vitamins.svg',
                'description' => 'كبسولات جيلاتينية رخوة سريعة الامتصاص تدعم صحة العظام والأسنان وتعزز كفاءة الجهاز المناعي وصحة المفاصل.',
                'features' => [
                    'تركيز عالي 5000 وحدة دولية للمساندة السريعة لنقص فيتامين د',
                    'خالي من الجلوتين واللاكتوز والمواد الحافظة والألوان الصناعية',
                    'كبسولات زيتية سهلة البلع سريعة الامتصاص',
                    'عبوة اقتصادية تكفي لشهرين كاملين',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'أوميجا 3 نقي بتركيز عالي لصحة القلب والذاكرة',
                'category' => 'فيتامينات ومكملات غذائية',
                'price' => 340.00,
                'stock' => 22,
                'image' => '/images/store/vitamins.svg',
                'description' => 'زيت سمك نقي مقطر جزيئياً غني بأحماض EPA و DHA لدعم صحة القلب والأوعية الدموية ووظائف الدماغ والمفاصل.',
                'features' => [
                    '1000 مجم زيت سمك نقي لكل كبسولة',
                    'بدون أي طعم أو رائحة سمك منفرة (بطعم الليمون الطبيعي)',
                    'مقطر جزيئياً ومفحوص معملياً لخلوه من المعادن الثقيلة والزئبق',
                    'يدعم التركيز وصحة العين والقلب ونضارة البشرة',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'أقراص فوارة زنك + فيتامين سي لدعم المناعة (20 قرصاً)',
                'category' => 'فيتامينات ومكملات غذائية',
                'price' => 110.00,
                'stock' => 50,
                'image' => '/images/store/vitamins.svg',
                'description' => 'أقراص فوارة سريعة الذوبان بنكهة البرتقال الطبيعي لتعزيز المناعة والوقاية من نزلات البرد وتخفيف أعراض الإرهاق اليومي.',
                'features' => [
                    '1000 مجم فيتامين C مع 15 مجم زنك عضوي عالي الامتصاص',
                    'طعم برتقال منعش ولذيذ وسريع الامتصاص',
                    'خالي من السكر ومناسب لمرضى السكري ومتبعي الحميات',
                    'أنبوبة محكمة الإغلاق تحتوي على 20 قرصاً فواراً',
                ],
                'is_visible' => true,
            ],

            // ─────────────────────────────────────────────────────────────
            // 3. إسعافات أولية ومستلزمات
            // ─────────────────────────────────────────────────────────────
            [
                'name' => 'حقيبة إسعافات أولية منزلية متكاملة (75 قطعة)',
                'category' => 'إسعافات أولية ومستلزمات',
                'price' => 350.00,
                'stock' => 16,
                'image' => '/images/store/first-aid.svg',
                'description' => 'حقيبة إسعافات أولية مجهزة بكافة المستلزمات الطبية للطوارئ المنزلية وحوادث السفر والسيارة، مقاومة للماء ومنظمة بفواصل ذكية.',
                'features' => [
                    'تشمل 75 قطعة معقمة للطوارئ والجروح والحروق السطحية',
                    'حقيبة صلبة مقاومة للماء والصدمات وسهلة الحمل',
                    'تحتوي على كتيب إرشادات الإسعافات الأولية السريعة بالعربية',
                    'ضمادات مطاطية ولاصق طبي وشاش معقم ومقص وملقط طبي',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'محلول مطهر بخاخ معقم للجروح والحروق السطحية 100 مل',
                'category' => 'إسعافات أولية ومستلزمات',
                'price' => 85.00,
                'stock' => 35,
                'image' => '/images/store/medical-supplies.svg',
                'description' => 'بخاخ مطهر واسع المدى يطهر الجروح والخدوش بدون وخز أو حرقان، يساعد على التئام الأنسجة السريع ويمنع العدوى البكتيرية.',
                'features' => [
                    'تركيبة غير مسببة للوخز أو الحرقان مناسبة تماماً للأطفال',
                    'بخاخ سريع التوزيع دون الحاجة للمس الجرح وتلويثه',
                    'مطهر ومعقم يقضي على 99.9% من الجراثيم والبكتيريا',
                    'حجم 100 مل مناسب للاستخدام المنزلي ولحقيبة الإسعافات',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'كمادات جل باردة وساخنة قابلة لإعادة الاستخدام',
                'category' => 'إسعافات أولية ومستلزمات',
                'price' => 95.00,
                'stock' => 28,
                'image' => '/images/store/medical-supplies.svg',
                'description' => 'كمادات جل طبية متعددة الاستخدامات لتخفيف آلام العضلات، الكدمات، الصداع، والتورم، تحفظ بالثلاجة أو تسخن بالميكروويف.',
                'features' => [
                    'استخدام مزدوج بارد (للحرارة والتورم) وساخن (للتقلصات والشد العضلي)',
                    'جل طبي مرن يتشكل مع منحنيات الجسم حتى في وضع التجميد',
                    'غلاف خارجي من القماش الناعم المريح والآمن على البشرة',
                    'قابلة للغسيل وإعادة الاستخدام لسنوات عديدة',
                ],
                'is_visible' => true,
            ],

            // ─────────────────────────────────────────────────────────────
            // 4. العناية بالبشرة والترطيب الطبي
            // ─────────────────────────────────────────────────────────────
            [
                'name' => 'كريم ترطيب طبي غني بالسيراميد للبشرة الحساسة والإكزيما 250 مل',
                'category' => 'العناية بالبشرة والترطيب الطبي',
                'price' => 280.00,
                'stock' => 20,
                'image' => '/images/store/skin-care.svg',
                'description' => 'كريم مرطب علاجي غني بالسيراميد وحمض الهيالورونيك لترميم الحاجز الجلدي وتخفيف الحكة والجفاف الشديد، معتمد من أطباء الجلدية.',
                'features' => [
                    'خالي تماماً من العطور والبارابين والكحول والمواد المهيجة',
                    'مناسب للوجه والجسم ولجميع أفراد العائلة والأطفال والرضع',
                    'ترطيب عميق يدوم 48 ساعة دون ملمس دهني أو دبق',
                    'عبوة مزودة بمضخة عملية واقتصادية بحجم 250 مل',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'واقي شمس طبي سائل حماية قصوى SPF 50+ (50 مل)',
                'category' => 'العناية بالبشرة والترطيب الطبي',
                'price' => 320.00,
                'stock' => 15,
                'image' => '/images/store/skin-care.svg',
                'description' => 'واقي شمس واسع النطاق يحمي من أشعة UVA و UVB الضارة، غير دهني وسريع الامتصاص، لا يترك أي أثر أبيض ومقاوم للماء والتعرق.',
                'features' => [
                    'حماية قصوى واسعة الطيف SPF 50+ ضد حروق الشمس والتصبغات',
                    'ملمس جاف سريع الامتصاص وخالي من اللمعان والزيوت',
                    'آمن على البشرة المعرضة لحب الشباب والبشرة الحساسة',
                    'مقاوم للماء والتعرق حتى 80 دقيقة من النشاط',
                ],
                'is_visible' => true,
            ],

            // ─────────────────────────────────────────────────────────────
            // 5. رعاية الأم والطفل
            // ─────────────────────────────────────────────────────────────
            [
                'name' => 'شفاط أنف كهربائي سيليكون طبي للأطفال الرضع',
                'category' => 'رعاية الأم والطفل',
                'price' => 460.00,
                'stock' => 14,
                'image' => '/images/store/baby-care.svg',
                'description' => 'شفاط أنف كهربائي لطيف برؤوس سيليكون طبية لينة لتنظيف إفرازات أنف الرضع والأطفال بأمان وهدوء دون إزعاجهم أثناء النوم.',
                'features' => [
                    '3 مستويات شفط آمنة ومدروسة تناسب عمر الرضيع وحجم الإفرازات',
                    'رؤوس سيليكون طبية لينة خالية تماماً من مادة BPA',
                    'شاشة عرض صغيرة وألحان مهدئة للطفل لتقليل التوتر أثناء الاستخدام',
                    'سهل الفك والغسيل وقابل للتعقيم بالماء المغلي',
                ],
                'is_visible' => true,
            ],
            [
                'name' => 'كريم وقاية وعلاج التهابات الحفاض بأكسيد الزنك والبابونج 120 جم',
                'category' => 'رعاية الأم والطفل',
                'price' => 130.00,
                'stock' => 40,
                'image' => '/images/store/baby-care.svg',
                'description' => 'مرهم حاجز واقي يحتوي على أكسيد الزنك وزبدة الشيا وخلاصة البابونج لعلاج الاحمرار والتهابات الحفاض لدى الأطفال من أول يوم.',
                'features' => [
                    'يكون حاجزاً واقياً فعالاً ضد الرطوبة والبلل واحتكاك الحفاض',
                    'غني بأكسيد الزنك الطبيعي والبانثينول لتهدئة فورية للاحمرار',
                    'خالي من البارابين والعطور الاصطناعية والمواد الكيميائية القاسية',
                    'آمن للاستخدام اليومي مع كل غيار حفاض للأطفال حديثي الولادة',
                ],
                'is_visible' => true,
            ],
        ];

        $createdProducts = [];

        foreach ($productsCatalog as $item) {
            $product = StoreProduct::on($connection)->withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'name' => $item['name'],
                ],
                [
                    'category' => $item['category'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'image' => $item['image'],
                    'description' => $item['description'],
                    'features' => $item['features'],
                    'is_visible' => $item['is_visible'],
                ]
            );

            $createdProducts[] = $product;
        }

        // Seed reviews & sample orders if patients exist
        $patient = Patient::on($connection)->withoutGlobalScopes()->where('clinic_id', $clinic->id)->first();
        if ($patient && count($createdProducts) >= 3) {
            $this->seedReviewsAndOrders($clinic, $patient, $createdProducts, $connection);
        }
    }

    /**
     * Seed realistic reviews and store orders with fulfillment stages.
     */
    private function seedReviewsAndOrders(Clinic $clinic, Patient $patient, array $products, string $connection): void
    {
        // 1. Seed customer reviews on first 4 products
        $sampleReviews = [
            ['rating' => 5, 'comment' => 'جهاز ممتاز ودقيق جداً ومطابق تماماً لقياسات المستشفى، سهل الاستخدام وسرعة التوصيل من العيادة كانت ممتازة.'],
            ['rating' => 5, 'comment' => 'منتج أصلي وممتاز جداً، ساعدني في متابعة طفلي الرضيع بسهولة أثناء فترة مرضه.'],
            ['rating' => 4, 'comment' => 'جودة عالية وخامات ممتازة وخدمة التوصيل محترمة وسريعة. أنصح به بشدة.'],
            ['rating' => 5, 'comment' => 'نصحني به دكتور العيادة وجربته ممتاز وخفيف على البشرة ومفعوله سريع جداً.'],
        ];

        foreach (array_slice($products, 0, min(4, count($products))) as $index => $product) {
            if (Schema::connection($connection)->hasTable('clinic_store_reviews')) {
                StoreReview::on($connection)->withoutGlobalScopes()->updateOrCreate(
                    [
                        'clinic_id' => $clinic->id,
                        'patient_id' => $patient->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'rating' => $sampleReviews[$index]['rating'],
                        'comment' => $sampleReviews[$index]['comment'],
                        'is_published' => true,
                    ]
                );
            }

            if (Schema::connection($connection)->hasTable('clinic_store_favorites') && $index < 2) {
                StoreFavorite::on($connection)->withoutGlobalScopes()->firstOrCreate([
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'product_id' => $product->id,
                ]);
            }
        }

        // 2. Seed demo orders across multiple statuses for doctor-admin fulfillment preview
        if (! Schema::connection($connection)->hasTable('clinic_store_orders')) {
            return;
        }

        $orderTemplates = [
            [
                'order_number' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'status' => 'confirmed',
                'product_index' => 0,
                'quantity' => 1,
                'address' => 'القاهرة - التجمع الخامس - الحي الأول فيلا 12',
            ],
            [
                'order_number' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'status' => 'shipping',
                'product_index' => 1,
                'quantity' => 1,
                'address' => 'الجيزة - الدقي - شارع مصدق أمام بنك مصر',
            ],
            [
                'order_number' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'status' => 'delivered',
                'product_index' => 2,
                'quantity' => 2,
                'address' => 'القاهرة - مدينة نصر - شارع عباس العقاد عمارة 40',
            ],
        ];

        foreach ($orderTemplates as $tpl) {
            $product = $products[$tpl['product_index']];
            $subtotal = (float) $product->price * $tpl['quantity'];

            $order = StoreOrder::on($connection)->withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'order_number' => $tpl['order_number'],
                ],
                [
                    'patient_id' => $patient->id,
                    'customer_name' => $patient->name ?: 'أحمد مصطفى',
                    'customer_phone' => $patient->phone ?: '01012345678',
                    'delivery_address' => $tpl['address'],
                    'subtotal' => $subtotal,
                    'shipping' => 0.00,
                    'total' => $subtotal,
                    'payment_method' => 'cash_on_delivery',
                    'payment_status' => $tpl['status'] === 'delivered' ? 'paid' : 'unpaid',
                    'status' => $tpl['status'],
                ]
            );

            if (Schema::connection($connection)->hasTable('clinic_store_order_items')) {
                StoreOrderItem::on($connection)->updateOrCreate(
                    [
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'product_name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $tpl['quantity'],
                        'line_total' => $subtotal,
                    ]
                );
            }
        }
    }
}

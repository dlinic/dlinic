<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Clinic;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class QaCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clinic = Clinic::first();
        $clinicId = $clinic?->id;

        $categories = [
            [
                'name' => 'حديثو الولادة والرضع',
                'slug' => 'newborn',
                'icon' => 'child_care',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'تغذية وفطام الطفل',
                'slug' => 'nutrition',
                'icon' => 'nutrition',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'الحرارة والتطعيمات',
                'slug' => 'fever-vaccines',
                'icon' => 'vaccines',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'حساسية الصدر والتنفس',
                'slug' => 'respiratory',
                'icon' => 'pulmonology',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'استشارات نمو وتطور',
                'slug' => 'growth',
                'icon' => 'monitoring',
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        $categoryMap = [];
        foreach ($categories as $catData) {
            $cat = QaCategory::updateOrCreate(
                ['slug' => $catData['slug']],
                array_merge($catData, ['clinic_id' => $clinicId])
            );
            $categoryMap[$cat->slug] = $cat->id;
        }

        // Seed initial approved FAQs linked to seeded pediatric categories
        $faqs = [
            [
                'category_slug' => 'fever-vaccines',
                'question' => 'ما هو التعامل السليم مع ارتفاع درجة حرارة الرضيع بعد تطعيم الشهرين؟',
                'details' => 'طفلي أخذ تطعيم الشهرين اليوم وحرارته وصلت 38.2 درجة مئوية ويبكي باستمرار.',
                'answer' => 'ارتفاع الحرارة الطفيف بعد التطعيم رد فعل مناعي طبيعي. يُعطى باراسيتامول نقط (مثل سيتال) بالجرعة المحددة حسب وزن الطفل كل 4-6 ساعات، مع عمل كمادات بماء الصنبور العادي (وليس بارداً أو ثلجاً) على جانبي الرقبة وتحت الإبطين.',
                'doctor_note' => 'إذا تجاوزت الحرارة 38.5 درجة أو استمرت أكثر من 48 ساعة أو صاحبها خمول شديد يرجى مراجعة العيادة فوراً.',
                'tags' => ['تطعيمات', 'ارتفاع الحرارة', 'باراسيتامول'],
                'likes_count' => 412,
                'views_count' => 5200,
                'published_at' => Carbon::now()->subDays(2),
            ],
            [
                'category_slug' => 'nutrition',
                'question' => 'متى أبدأ إدخال الطعام التكميلي للرضيع وما هي أول وجبة مقترحة؟',
                'details' => 'طفلي أتم 5 أشهر ونصف وأريد معرفة التوقيت الصحيح لإدخال الأكل الصلب.',
                'answer' => 'البدء المثالي عند إتمام الشهر السادس (أو بين 4 إلى 6 أشهر إذا كانت الرقبة ثابتة ويُبدي الطفل اهتماماً بالطعام). نبدأ بخضروات مسلوقة ومهروسة جيداً مثل الكوسة أو الجزر، صنف واحد لمدة 3 أيام متتالية لملاحظة أي حساسية قبل إدخال صنف جديد.',
                'doctor_note' => 'ممنوع تماماً إضافة الملح أو السكر أو العسل الأبيض قبل إتمام العام الأول.',
                'tags' => ['تغذية الرضع', 'الفطام', 'وجبات صحية'],
                'likes_count' => 380,
                'views_count' => 4600,
                'published_at' => Carbon::now()->subDays(5),
            ],
            [
                'category_slug' => 'newborn',
                'question' => 'كيف أفرق بين الصفراء الفسيولوجية الطبيعية والصفراء المرضية عند حديثي الولادة؟',
                'details' => 'لون بشرة وعين طفلي في اليوم الرابع يميل للاصفرار، فهل يحتاج حضانة؟',
                'answer' => 'الصفراء الفسيولوجية تظهر غالباً في اليوم الثاني أو الثالث وتصل ذروتها باليوم الرابع وتتراجع تدريجياً. أما إذا ظهر الاصفرار في أول 24 ساعة من الولادة، أو كان يمتد للبطن والقدمين مع خمول في الرضاعة، فهذا يستدعي قياس نسبة الصفراء بالدم فوراً.',
                'doctor_note' => 'الرضاعة الطبيعية المنتظمة والمتقاربة تساعد في تصريف البليروبين وتسريع تعافي الطفل.',
                'tags' => ['حديثو الولادة', 'الصفراء', 'فحوصات المبتسرين'],
                'likes_count' => 530,
                'views_count' => 6700,
                'published_at' => Carbon::now()->subDays(10),
            ],
            [
                'category_slug' => 'respiratory',
                'question' => 'طفلي يعاني من كحة ونوبات تزييق بالصدر ليلاً، كيف أتعامل مع جلسات الاستنشاق؟',
                'details' => 'تزداد الكحة عند النوم وتتحسن بالنهار مع وجود بلغم خفيف.',
                'answer' => 'تزييق الصدر الليلي يشير لحساسية شعبية أو التهاب قصيبات هوائية. يُنصح بعمل جلسات استنشاق بجهاز النيبولايزر بمحلول ملح وموسع شعب هوائية حسب إرشادات الطبيب، مع رفع رأس الطفل قليلاً أثناء النوم وتجنب البخور والعطور تماماً.',
                'doctor_note' => 'احرصي على تنظيف الأنف بمحلول فسيولوجي قبل الرضاعة وقبل النوم مباشرة.',
                'tags' => ['حساسية الصدر', 'نيبولايزر', 'كحة الأطفال'],
                'likes_count' => 495,
                'views_count' => 5800,
                'published_at' => Carbon::now()->subDays(18),
            ],
            [
                'category_slug' => 'growth',
                'question' => 'ما هي الجرعة الوقائية الصحيحة لفيتامين د (Vi-Drop) للرضع من عمر يوم؟',
                'details' => 'هل يحتاج كل طفل رضيع لفيتامين د حتى لو كان يرضع طبيعياً؟',
                'answer' => 'نعم، توصي الأكاديمية الأمريكية لطب الأطفال بإعطاء 400 وحدة دولية يومياً (ما يعادل 4 نقاط من في-دروب يومياً) لجميع الرضع من اليوم الأول للولادة وطوال السنة الأولى، للوقاية من لين العظام ودعم التسنين والمناعة.',
                'doctor_note' => 'تُعطى النقط في نفس الموعد يومياً ويفضل وضعها مباشرة على اللسان أو على حلمة الثدي.',
                'tags' => ['فيتامين د', 'نمو الطفل', 'وقاية ومناعة'],
                'likes_count' => 610,
                'views_count' => 7400,
                'published_at' => Carbon::now()->subDays(25),
            ],
        ];

        foreach ($faqs as $faq) {
            $catId = $categoryMap[$faq['category_slug']] ?? null;
            QaQuestion::updateOrCreate(
                ['question' => $faq['question']],
                [
                    'clinic_id' => $clinicId,
                    'category_id' => $catId,
                    'details' => $faq['details'],
                    'answer' => $faq['answer'],
                    'doctor_note' => $faq['doctor_note'],
                    'tags' => $faq['tags'],
                    'status' => 'answered',
                    'is_published' => true,
                    'is_anonymous' => true,
                    'views_count' => $faq['views_count'],
                    'likes_count' => $faq['likes_count'],
                    'published_at' => $faq['published_at'],
                ]
            );
        }

        // Seed Dental FAQs for Clinic 2 (Dental Center) if exists
        $clinic2 = Clinic::skip(1)->first();
        if ($clinic2) {
            $dentalCategories = [
                [
                    'name' => 'زراعة وتجميل الأسنان',
                    'slug' => 'dental-implants',
                    'icon' => 'dentistry',
                    'sort_order' => 1,
                    'is_active' => true,
                ],
                [
                    'name' => 'تبييض الأسنان وهوليوود سمايل',
                    'slug' => 'teeth-whitening',
                    'icon' => 'flare',
                    'sort_order' => 2,
                    'is_active' => true,
                ],
                [
                    'name' => 'تقويم الأسنان الشفاف',
                    'slug' => 'orthodontics',
                    'icon' => 'straighten',
                    'sort_order' => 3,
                    'is_active' => true,
                ],
            ];

            $dentalCategoryMap = [];
            foreach ($dentalCategories as $catData) {
                $cat = QaCategory::updateOrCreate(
                    ['slug' => $catData['slug'] . '-' . $clinic2->id],
                    array_merge($catData, ['clinic_id' => $clinic2->id])
                );
                $dentalCategoryMap[$catData['slug']] = $cat->id;
            }

            $dentalFaqs = [
                [
                    'category_slug' => 'dental-implants',
                    'question' => 'متى يمكنني تناول الطعام الطبيعي بعد جلسة زراعة الأسنان الفورية؟',
                    'details' => 'أجريت زراعة سن فوري بالأمس وأود معرفة متى أعود للأكل بصورة طبيعية.',
                    'answer' => 'يُنصح بتناول أطعمة لينة ودافئة خلال أول 48 إلى 72 ساعة وتجنب المضغ المباشر على موضع الغرسة، ثم العودة للنظام الطبيعي تدريجياً مع تجنب المأكولات الصلبة جداً في أول أسبوعين.',
                    'doctor_note' => 'المضمضة برفق بالماء والملح أو الغسول الموصوف بعد الوجبات أمر ضروري للتعقيم والتئام اللثة.',
                    'tags' => ['زراعة الأسنان', 'نصائح ما بعد الجراحة', 'تغذية'],
                    'likes_count' => 320,
                    'views_count' => 4100,
                    'published_at' => Carbon::now()->subDays(4),
                ],
                [
                    'category_slug' => 'teeth-whitening',
                    'question' => 'كم تدوم نتيجة تبييض الأسنان بالليزر وكيف أحافظ عليها من التصبغ؟',
                    'details' => 'أرغب في عمل جلسة تبييض زووم ولكن أخشى عودة الاصفرار سريعاً.',
                    'answer' => 'تدوم نتائج التبييض عادة من سنة إلى سنتين بالالتزام بالقواعد البسيطة: التقليل من الشاي والقهوة والمشروبات الغازية الملونة، والامتناع عن التدخين، والحرص على تنظيف الأسنان بمعجون وقائي مرتين يومياً.',
                    'doctor_note' => 'الالتزام بنظام غذائي أبيض (تجنب الأطعمة الغنية بالصلصات الملونة) لأول 48 ساعة بعد الجلسة يضمن ثبات اللون لأقصى فترة.',
                    'tags' => ['تبييض الأسنان', 'زووم 4', 'ابتسامة هوليوود'],
                    'likes_count' => 290,
                    'views_count' => 3800,
                    'published_at' => Carbon::now()->subDays(8),
                ],
            ];

            foreach ($dentalFaqs as $faq) {
                $catId = $dentalCategoryMap[$faq['category_slug']] ?? null;
                QaQuestion::updateOrCreate(
                    ['question' => $faq['question']],
                    [
                        'clinic_id' => $clinic2->id,
                        'category_id' => $catId,
                        'details' => $faq['details'],
                        'answer' => $faq['answer'],
                        'doctor_note' => $faq['doctor_note'],
                        'tags' => $faq['tags'],
                        'status' => 'answered',
                        'is_published' => true,
                        'is_anonymous' => true,
                        'views_count' => $faq['views_count'],
                        'likes_count' => $faq['likes_count'],
                        'published_at' => $faq['published_at'],
                    ]
                );
            }
        }
    }
}

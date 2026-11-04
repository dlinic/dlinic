<?php

declare(strict_types=1);

namespace Modules\Patient\Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;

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
                'name' => 'ضغط الدم والنبض',
                'slug' => 'bp',
                'icon' => 'vital_signs',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'أدوية القلب والجرعات',
                'slug' => 'meds',
                'icon' => 'medication',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'القسطرة والشرايين',
                'slug' => 'cath',
                'icon' => 'cardiology',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'التغذية والرياضة',
                'slug' => 'diet',
                'icon' => 'nutrition',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'استشارات عامة',
                'slug' => 'general',
                'icon' => 'health_and_safety',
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

        // Seed initial approved FAQs linked to seeded categories
        $faqs = [
            [
                'category_slug' => 'bp',
                'question' => 'هل نغزات الصدر تعني بالضرورة وجود مشكلة خطيرة في الشرايين التاجية؟',
                'details' => 'أشعر بنغزات متقطعة في الجانب الأيسر من الصدر وأود معرفة متى تكون مقلقة.',
                'answer' => 'ليست كل نغزة بالصدر تعني مشكلة بالشرايين. أغلب النغزات العابرة والسطحية سببها تقلصات عضلية بجدار الصدر أو ارتداد حمضي مريئي أو توتر عصبي. لكن يجب التوجه للطوارئ فوراً إذا كان الألم ضاغطاً كحجر على منتصف الصدر وممتداً للكتف الأيسر أو الفك ومصحوباً بتعرق بارد.',
                'doctor_note' => 'أنصح بإجراء رسم قلب إلكتروني واختبار جهد إذا كان الألم يتكرر أثناء المشي أو صعود الدرج.',
                'tags' => ['آلام الصدر', 'الشرايين', 'رسم قلب'],
                'likes_count' => 342,
                'views_count' => 4800,
                'published_at' => Carbon::now()->subDays(3),
            ],
            [
                'category_slug' => 'bp',
                'question' => 'ما هو الوقت الأنسب لتناول أدوية علاج ضغط الدم في اليوم؟',
                'details' => 'أتناول علاج الضغط يومياً وأرغب بمعرفة أفضل وقت لتفادي الارتفاع المفاجئ.',
                'answer' => 'القاعدة العامة تفضل تناول أدوية الضغط صباحاً، لكن الدراسات أثبتت أن المرضى الذين يعانون من ارتفاع الضغط الليلي يستفيدون أكثر من تناول جرعة المساء قبل النوم لتقليل مخاطر الجلطات الصباحية.',
                'doctor_note' => 'يجب الرجوع لجرعتك المحددة ومراقبة قياسات جهاز الضغط المنزلي أسبوعياً وتسجيلها بملفك.',
                'tags' => ['أدوية الضغط', 'الجرعات', 'متابعة منزلية'],
                'likes_count' => 289,
                'views_count' => 3600,
                'published_at' => Carbon::now()->subDays(7),
            ],
            [
                'category_slug' => 'cath',
                'question' => 'كم المدة اللازمة للراحة والتعافي بعد إجراء القسطرة التشخيصية؟',
                'details' => 'أجريت قسطرة تشخيصية وأريد معرفة متى أستطيع العودة للعمل والحياة اليومية.',
                'answer' => 'إذا كانت القسطرة عبر الشريان الكعبري بالرسغ، فيمكن للمريض المشي مباشرة والخروج بعد 4-6 ساعات، والعودة للعمل المكتبي بعد 48 ساعة مع تجنب رفع أوزان ثقيلة باليد المعالجة لمدة 5 أيام.',
                'doctor_note' => 'في حال حدوث أي تورم أو نزيف موضعي بمكان الشك يجب الضغط عليه والتواصل المباشر مع طوارئ العيادة.',
                'tags' => ['قسطرة قلبية', 'التعافي', 'تعليمات الخروج'],
                'likes_count' => 512,
                'views_count' => 6200,
                'published_at' => Carbon::now()->subDays(14),
            ],
            [
                'category_slug' => 'meds',
                'question' => 'هل يمكن التوقف عن أدوية الكوليسترول (الستاتينات) عند انتظام التحليل؟',
                'details' => 'فحص الكوليسترول الأخير أظهر نتائج طبيعية فهل أوقف العلاج؟',
                'answer' => 'الجواب القاطع هو: لا يجب إيقافها دون مراجعة الطبيب المعالج. انتظام نسبة الكوليسترول بالدم هو نتيجة مباشرة لتناول الدواء، وأدوية الستاتين تحمي بطانة الشرايين وتثبت اللويحات الدهنية لمنع الجلطات.',
                'doctor_note' => 'إيقاف الدواء المفاجئ يسبب قفزة عكسية في مستويات الدهون الضارة (LDL).',
                'tags' => ['كوليسترول', 'ستاتين', 'شرايين القلب'],
                'likes_count' => 420,
                'views_count' => 5100,
                'published_at' => Carbon::now()->subDays(30),
            ],
            [
                'category_slug' => 'meds',
                'question' => 'ماذا أفعل إذا نسيت تناول جرعة مسيل الدم (مثل الأسبرين أو البلافيكس)؟',
                'details' => 'نسيت جرعتي الصباحية من المسيل، كيف أتصرف؟',
                'answer' => 'إذا تذكرت الجرعة في نفس اليوم فتناولها مباشرة. وإذا تذكرت في اليوم التالي أو قرب موعد الجرعة التالية، خذ جرعتك العادية فقط ولا تضاعف الجرعة مطلقاً لتجنب مخاطر النزيف الحاد.',
                'doctor_note' => 'استخدم منبه الأدوية المدمج في تطبيق العيادة لجدولة التنبيهات الدقيقة.',
                'tags' => ['مسيلات الدم', 'الجرعات المنسية', 'إرشادات دوائية'],
                'likes_count' => 198,
                'views_count' => 2900,
                'published_at' => Carbon::now()->subDays(35),
            ],
            [
                'category_slug' => 'diet',
                'question' => 'ما هي كمية الملح المسموح بها يومياً لمريض قصور عضلة القلب وضغط الدم؟',
                'details' => 'أريد معرفة المعدل الآمن لتناول الصوديوم بدون أضرار على القلب.',
                'answer' => 'الكمية المثالية هي أقل من 1500 إلى 2000 ملغ من الصوديوم (حوالي نصف إلى ثلثي ملعقة صغيرة من ملح الطعام موزعة على وجبات اليوم بالكامل). انتبه للأملاح الخفية في الصلصات والأجبان والمأكولات المصنعة.',
                'doctor_note' => 'استبدل الملح بالليمون والبهارات والأعشاب الطبيعية لتعزيز النكهة دون ضرر.',
                'tags' => ['تغذية صحية', 'أملاح الطعام', 'قصور القلب'],
                'likes_count' => 376,
                'views_count' => 4100,
                'published_at' => Carbon::now()->subDays(60),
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

        // Seed realistic pending questions waiting for doctor reply
        $pendingQuestions = [
            [
                'category_slug' => 'bp',
                'question' => 'هل من الطبيعي الشعور بدوخة خفيفة عند الوقوف بعد أخذ جرعة علاج الضغط صباحاً؟',
                'details' => 'بدأت العلاج منذ 3 أيام وأشعر بدوار خفيف فقط عند النهوض السريع من الفراش.',
                'status' => 'pending',
                'is_published' => false,
                'is_anonymous' => false,
            ],
            [
                'category_slug' => 'cath',
                'question' => 'أجريت قسطرة تشخيصية منذ شهرين، هل ممارسة رياضة المشي السريع آمنة لي حالياً؟',
                'details' => 'أرغب ببدء نشاط رياضي خفيف لإنقاص الوزن وتحسين اللياقة البدنية.',
                'status' => 'pending',
                'is_published' => false,
                'is_anonymous' => false,
            ],
        ];

        foreach ($pendingQuestions as $pq) {
            $catId = $categoryMap[$pq['category_slug']] ?? null;
            QaQuestion::firstOrCreate(
                ['question' => $pq['question']],
                [
                    'clinic_id' => $clinicId,
                    'category_id' => $catId,
                    'details' => $pq['details'],
                    'status' => 'pending',
                    'is_published' => false,
                    'is_anonymous' => false,
                    'views_count' => 0,
                    'likes_count' => 0,
                ]
            );
        }
    }
}

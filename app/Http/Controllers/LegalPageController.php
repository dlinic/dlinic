<?php

namespace App\Http\Controllers;

use App\Services\AppContentService;
use App\Services\LandingPageService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The platform's public privacy policy and terms: open to everyone (store reviewers,
 * visitors, the apps), without a clinic or the native app.
 */
class LegalPageController extends Controller
{
    public function __construct(private readonly LandingPageService $landing) {}

    public function privacy(Request $request): View
    {
        return $this->page($request, 'platform_privacy', 'legal.privacy_title');
    }

    public function terms(Request $request): View
    {
        return $this->page($request, 'platform_terms', 'legal.terms_title');
    }

    public function refund(Request $request): View
    {
        return $this->page($request, 'platform_refund', 'legal.refund_title');
    }

    /**
     * How to delete an account: the public link the app stores ask for. It explains the
     * in-app way and the email way; nothing is deleted from this page itself.
     */
    public function accountDeletion(Request $request): View
    {
        $locale = $this->locale($request);
        $settings = $this->landing->getSettings();
        $email = (string) ($settings['landing_contact_email'] ?? '');
        $contact = $email !== '' ? $email : ($locale === 'ar' ? 'الدعم من داخل التطبيق' : 'in-app support');
        $text = $locale === 'ar'
            ? "## طلب حذف الحساب\nتقدر تطلب حذف حسابك في Dlinic وكل بياناته في أي وقت.\n## من داخل التطبيق\n- افتح التطبيق وادخل بحسابك.\n- روح على الملف الشخصي ثم «حذف الحساب».\n- أكّد الطلب، وهيتراجع ويتنفذ خلال أيام قليلة.\n## من غير التطبيق\n- ابعت طلب الحذف من رقم التليفون المسجل إلى: {$contact}\n## إيه اللي بيتمسح\n- الاسم ورقم التليفون والبريد والرقم القومي وكلمة المرور وجلسات الدخول.\n- بعض السجلات الطبية والمالية ممكن يتم الاحتفاظ بيها المدة اللي يفرضها القانون، وبعدها تتمسح."
            : "## Request account deletion\nYou can ask for your Dlinic account and its data to be deleted at any time.\n## In the app\n- Open the app and sign in.\n- Go to Profile, then “Delete account”.\n- Confirm; the request is reviewed and carried out within a few days.\n## Without the app\n- Send a deletion request from your registered phone number to: {$contact}\n## What is deleted\n- Your name, phone number, email, national ID, password and sign-in sessions.\n- Some medical and payment records may be kept for the period the law requires, then deleted.";

        return view('public.legal', [
            'locale' => $locale,
            'title' => $locale === 'ar' ? 'حذف الحساب' : 'Account deletion',
            'blocks' => self::blocks($text),
            'brandName' => (string) ($settings["landing_brand_name_{$locale}"] ?? $settings['landing_brand_name_ar'] ?? 'Dlinic'),
            'otherLang' => $locale === 'ar' ? 'en' : 'ar',
        ]);
    }

    private function locale(Request $request): string
    {
        $locale = in_array($request->query('lang'), ['ar', 'en'], true)
            ? $request->query('lang')
            : (in_array(session('landing_locale'), ['ar', 'en'], true) ? session('landing_locale') : 'ar');
        app()->setLocale($locale);

        return $locale;
    }

    private function page(Request $request, string $key, string $titleKey): View
    {
        $locale = in_array($request->query('lang'), ['ar', 'en'], true)
            ? $request->query('lang')
            : (in_array(session('landing_locale'), ['ar', 'en'], true) ? session('landing_locale') : 'ar');
        app()->setLocale($locale);

        $settings = $this->landing->getSettings();
        $email = (string) ($settings['landing_contact_email'] ?? '');

        return view('public.legal', [
            'locale' => $locale,
            'title' => __($titleKey),
            'blocks' => self::blocks(AppContentService::platformText($key, $locale, $email)),
            'brandName' => (string) ($settings["landing_brand_name_{$locale}"] ?? $settings['landing_brand_name_ar'] ?? 'Dlinic'),
            'otherLang' => $locale === 'ar' ? 'en' : 'ar',
        ]);
    }

    /**
     * Plain text to blocks: "## " lines are headings, "- " lines are list items,
     * other lines are paragraphs.
     *
     * @return list<array{type: string, text: string|list<string>}>
     */
    public static function blocks(string $text): array
    {
        $blocks = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, '## ')) {
                $blocks[] = ['type' => 'heading', 'text' => trim(substr($line, 3))];
            } elseif (str_starts_with($line, '- ')) {
                $last = array_key_last($blocks);
                if ($last !== null && $blocks[$last]['type'] === 'list') {
                    $blocks[$last]['text'][] = trim(substr($line, 2));
                } else {
                    $blocks[] = ['type' => 'list', 'text' => [trim(substr($line, 2))]];
                }
            } else {
                $blocks[] = ['type' => 'paragraph', 'text' => $line];
            }
        }

        return $blocks;
    }
}

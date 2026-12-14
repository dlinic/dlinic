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

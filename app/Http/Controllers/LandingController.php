<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Mobile\WelcomeController;
use App\Models\LandingContactMessage;
use App\Services\LandingPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __construct(
        private readonly LandingPageService $landingPageService,
    ) {}

    public function index(Request $request): View|Response|RedirectResponse
    {
        if ($this->isNativeAppClient($request)) {
            return app(WelcomeController::class)->index($request);
        }

        if (! LandingPageService::isLandingEnabled()) {
            return response()->view('public.app-only', [], 200);
        }

        return $this->renderLanding($request);
    }

    public function preview(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        // While the landing page is turned off, only a signed-in admin can preview it.
        if (! LandingPageService::isLandingEnabled() && ! auth('web')->check()) {
            return response()->view('public.app-only', [], 200);
        }

        // The same page lives at "/": the preview copy is never indexed.
        return response($this->renderLanding($request))->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        $resolved = in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';
        session(['landing_locale' => $resolved]);
        cookie()->queue('landing_locale', $resolved, 60 * 24 * 365);

        // Back to the page the visitor came from, only if it is on this site.
        $redirectTo = url()->previous();
        $scheme = strtolower((string) parse_url((string) $redirectTo, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url((string) $redirectTo, PHP_URL_HOST));
        if (! $redirectTo
            || str_contains($redirectTo, '/landing/locale/')
            || ! in_array($scheme, ['http', 'https'], true)
            || $host !== strtolower($request->getHost())) {
            $redirectTo = route('landing.home');
        }

        return redirect()->to($redirectTo);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        // The form is off (or the whole page is): nothing is saved.
        $settings = $this->landingPageService->getSettings();
        if (! LandingPageService::isLandingEnabled() || (string) ($settings['landing_contact_form_enabled'] ?? '1') !== '1') {
            abort(404);
        }
        // Hidden field that people never fill: a bot that fills it gets a silent "thank you".
        if (trim((string) $request->input('website', '')) !== '') {
            return redirect()->to(route('landing.home').'#contact');
        }

        $validated = $request->validate([
            'name'    => ['required', 'string', 'min:2', 'max:120'],
            'email'   => ['required', 'email', 'max:160'],
            'phone'   => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:5', 'max:4000'],
        ]);

        LandingContactMessage::create([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'phone'      => $validated['phone'] ?? null,
            'subject'    => $validated['subject'] ?? null,
            'message'    => $validated['message'],
            'status'     => LandingContactMessage::STATUS_NEW,
            'locale'     => $locale,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);

        $successMsg = $locale === 'ar'
            ? 'تم استلام رسالتك بنجاح! سيتواصل معك فريق دلينيك قريباً.'
            : 'Thank you! Your message has been received and our team will reply soon.';

        return redirect()->to(route('landing.home').'#contact')->with('landing_contact_success', $successMsg);
    }

    private function renderLanding(Request $request): View
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        $payload = $this->landingPageService->getPublicPayload();

        return view('landing.index', [
            'settings'          => $payload['settings'],
            'items'             => $payload['items'],
            'sections'          => $payload['sections'],
            'packages'          => $payload['packages'],
            'clinicsPublic'     => $payload['clinicsPublic'] ?? collect(),
            'specialtiesPublic' => $payload['specialtiesPublic'] ?? collect(),
            'locale'            => $locale,
            'isAr'              => $locale === 'ar',
        ]);
    }

    private function resolveLocale(Request $request): string
    {
        $queryLang = $request->query('lang');
        if (in_array($queryLang, ['ar', 'en'], true)) {
            session(['landing_locale' => $queryLang]);
            cookie()->queue('landing_locale', $queryLang, 60 * 24 * 365);

            return $queryLang;
        }

        $sessionLang = session('landing_locale') ?? $request->cookie('landing_locale');

        return in_array($sessionLang, ['ar', 'en'], true) ? $sessionLang : 'ar';
    }

    private function isNativeAppClient(Request $request): bool
    {
        if ((bool) config('nativephp-internal.running', false)) {
            return true;
        }

        $userAgent = (string) $request->userAgent();

        return $request->query('app') === '1'
            || $request->header('X-Native-App') === '1'
            || $request->header('X-NativePHP') === '1'
            || $request->header('X-NativePHP-Req-Id') !== null
            || str_contains($userAgent, 'NativePHP');
    }
}

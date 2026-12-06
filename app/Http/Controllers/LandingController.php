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

    public function preview(Request $request): View
    {
        return $this->renderLanding($request);
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        $resolved = in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';
        session(['landing_locale' => $resolved]);
        cookie()->queue('landing_locale', $resolved, 60 * 24 * 365);

        $redirectTo = url()->previous();
        if (! $redirectTo || str_contains($redirectTo, '/landing/locale/')) {
            $redirectTo = route('landing.home');
        }

        return redirect()->to($redirectTo);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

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

        return redirect()->to(url()->previous() . '#contact')->with('landing_contact_success', $successMsg);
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

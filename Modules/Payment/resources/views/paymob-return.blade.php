<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('mobile.payment_return.page_title') }}</title>
    <style>
        :root {
            color-scheme: light;
            --brand: #0ea5e9;
            --brand-dark: #0369a1;
            --ok: #059669;
            --fail: #dc2626;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --bg: #f8fafc;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background:
                radial-gradient(circle at 20% 10%, rgba(14, 165, 233, 0.12), transparent 45%),
                radial-gradient(circle at 85% 90%, rgba(3, 105, 161, 0.10), transparent 42%),
                var(--bg);
            color: var(--text);
            font-family: "Cairo", "Segoe UI", Tahoma, Arial, sans-serif;
        }

        .card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 28px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 24px 60px -30px rgba(15, 23, 42, 0.35);
        }

        .logo { width: 116px; height: auto; margin: 0 auto 20px; display: block; }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(14, 165, 233, 0.10);
            color: var(--brand-dark);
            font-size: 12.5px;
            font-weight: 700;
        }

        .dot { width: 7px; height: 7px; border-radius: 50%; background: var(--brand); }

        h1 { margin: 0 0 12px; font-size: 23px; font-weight: 800; }
        h1.ok { color: var(--ok); }
        h1.fail { color: var(--fail); }

        p {
            margin: 0 auto;
            max-width: 340px;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.9;
        }

        .code { direction: ltr; unicode-bidi: isolate; white-space: nowrap; font-weight: 700; color: var(--text); }

        .hint { margin-top: 18px; font-size: 13px; }

        .app-btn {
            display: block;
            margin: 24px auto 0;
            max-width: 320px;
            padding: 14px 20px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--brand), var(--brand-dark));
            color: #ffffff;
            font-size: 15px;
            font-weight: 800;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <main class="card">
        <img class="logo" src="{{ asset('images/dlinic/Dlinic_Logo_Transparent.png') }}" alt="Dlinic">
        <div class="badge"><span class="dot"></span> {{ __('mobile.payment_return.badge') }}</div>
        @if ($succeeded)
            <h1 class="ok">{{ __('mobile.payment_return.title') }}</h1>
            <p>{!! str_replace(':code', '<span class="code">'.e($bookingCode).'</span>', e(__('mobile.payment_return.body'))) !!}</p>
        @else
            <h1 class="fail">{{ __('mobile.payment_return.title_failed') }}</h1>
            <p>{!! str_replace(':code', '<span class="code">'.e($bookingCode).'</span>', e(__('mobile.payment_return.body_failed'))) !!}</p>
        @endif
        @if (! empty($appUrl))
            <a class="app-btn" href="{{ $appUrl }}">{{ __('mobile.payment_return.open_app') }}</a>
        @endif
        <p class="hint">{{ __('mobile.payment_return.hint') }}</p>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>دلينيك — التطبيق</title>
    <style>
        :root {
            color-scheme: light;
            --brand: #0ea5e9;
            --brand-dark: #0369a1;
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
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 24px 60px -30px rgba(15, 23, 42, 0.35);
        }

        .logo {
            width: 132px;
            height: auto;
            margin: 0 auto 22px;
            display: block;
        }

        h1 {
            margin: 0 0 12px;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        p {
            margin: 0 auto;
            max-width: 340px;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.9;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(14, 165, 233, 0.10);
            color: var(--brand-dark);
            font-size: 12.5px;
            font-weight: 700;
        }

        .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--brand);
        }

        .divider {
            height: 1px;
            background: var(--border);
            margin: 28px 0 18px;
        }

        .staff {
            font-size: 13px;
            color: var(--muted);
        }

        .staff a {
            color: var(--brand-dark);
            font-weight: 700;
            text-decoration: none;
        }

        .staff a:hover { text-decoration: underline; }
    </style>
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>
<body>
    <main class="card">
        <img class="logo" src="{{ asset('images/dlinic/Dlinic_Logo_Transparent.png') }}" alt="Dlinic">
        <div class="badge"><span class="dot"></span> تطبيق الموبايل</div>
        <h1>دلينيك متاح من خلال التطبيق</h1>
        <p>
            هذه الشاشات مخصّصة لتطبيق دلينيك على الموبايل فقط.
            حمّل التطبيق من المتجر، أو تواصل مع عيادتك للحصول على رابط التحميل.
        </p>
        <div class="divider"></div>
        <div class="staff">
            من فريق العمل؟ <a href="{{ route('admin.login') }}">دخول لوحة الإدارة</a>
        </div>
    </main>
</body>
</html>

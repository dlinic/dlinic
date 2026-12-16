@php($isAr = $locale === 'ar')
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — {{ $brandName }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <style>
        :root { color-scheme: light; --brand: #0875D1; --text: #0B172A; --muted: #52637A; --border: #DCE6F2; --bg: #F8FBFD; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font-family: "Cairo", "Segoe UI", Tahoma, Arial, sans-serif; line-height: 1.85; }
        header { background: #fff; border-bottom: 1px solid var(--border); }
        .bar { max-width: 820px; margin: 0 auto; padding: 14px 20px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .bar img { height: 34px; width: auto; display: block; }
        .bar nav { display: flex; flex-wrap: wrap; gap: 14px; font-size: 14px; font-weight: 700; }
        a { color: var(--brand); text-decoration: none; }
        a:hover { text-decoration: underline; }
        main { max-width: 820px; margin: 0 auto; padding: 32px 20px 56px; }
        .card { background: #fff; border: 1px solid var(--border); border-radius: 20px; padding: 28px 26px; }
        h1 { margin: 0 0 18px; font-size: 26px; font-weight: 800; }
        h2 { margin: 26px 0 8px; font-size: 18px; font-weight: 800; }
        p { margin: 0 0 12px; }
        ul { margin: 0 0 12px; padding-inline-start: 22px; }
        li { margin-bottom: 6px; }
        footer { text-align: center; color: var(--muted); font-size: 13px; padding: 0 20px 32px; }
    </style>
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>
<body>
    <header>
        <div class="bar">
            <a href="{{ route('landing.home') }}"><img src="{{ asset('images/dlinic/Dlinic_Logo_Transparent.png') }}" alt="{{ $brandName }}"></a>
            <nav>
                <a href="{{ route('legal.privacy', ['lang' => $locale]) }}">{{ __('legal.privacy_title') }}</a>
                <a href="{{ route('legal.terms', ['lang' => $locale]) }}">{{ __('legal.terms_title') }}</a>
                <a href="{{ route('legal.refund', ['lang' => $locale]) }}">{{ __('legal.refund_title') }}</a>
                <a href="{{ request()->url() }}?lang={{ $otherLang }}" hreflang="{{ $otherLang }}">{{ $otherLang === 'en' ? 'English' : 'العربية' }}</a>
            </nav>
        </div>
    </header>
    <main>
        <article class="card">
            <h1>{{ $title }}</h1>
            @foreach ($blocks as $block)
                @if ($block['type'] === 'heading')
                    <h2>{{ $block['text'] }}</h2>
                @elseif ($block['type'] === 'list')
                    <ul>
                        @foreach ($block['text'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p>{{ $block['text'] }}</p>
                @endif
            @endforeach
        </article>
    </main>
    <footer>
        <a href="{{ route('landing.home') }}">{{ __('legal.back_home') }}</a> · © {{ date('Y') }} {{ $brandName }}
    </footer>
</body>
</html>

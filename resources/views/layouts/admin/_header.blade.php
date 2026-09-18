<!-- Navbar-->
<header class="app-header">
    <a class="app-header__logo" href="{{ route('admin.dashboard') }}">
        <span class="logo-badge">
            <span class="material-symbols-outlined">medical_services</span>
        </span>
        <span>{{ __('auth.app_name') }}</span>
    </a>

    <!-- Sidebar toggle button-->
    <a class="app-sidebar__toggle" href="#" data-toggle="sidebar" aria-label="تبديل القائمة">
        <span class="material-symbols-outlined">menu</span>
    </a>

    <!-- Navbar Right Menu-->
    <ul class="app-nav">
        <!-- Language Switcher -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="اختيار اللغة">
                <span class="material-symbols-outlined">translate</span>
                <span>{{ LaravelLocalization::getCurrentLocaleNative() }}</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right">
                @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    <li>
                        <a class="dropdown-item" rel="alternate" hreflang="{{ $localeCode }}" href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}">
                            {{ $properties['native'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </li>

        <!-- User Profile Dropdown -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="الملف الشخصي">
                <span class="material-symbols-outlined" style="font-size: 26px;">account_circle</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right">
                <li class="px-3 py-2 border-bottom mb-2">
                    <div class="font-weight-bold text-dark text-truncate" style="font-size: 13.5px;">{{ auth('web')->user()->name }}</div>
                    <small class="text-muted text-truncate d-block" dir="ltr" style="text-align: right; font-size: 11px;">{{ auth('web')->user()->email }}</small>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center" href="#">
                        <span class="material-symbols-outlined text-primary">person</span>
                        <span>{{ __('auth.profile') }}</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center text-danger" href="{{ route('admin.logout') }}"
                        onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                        <span class="material-symbols-outlined text-danger">logout</span>
                        <span>{{ __('auth.logout') }}</span>
                        <form id="logout-form" action="{{ route('admin.logout') }}" method="get" style="display: none;">
                            @csrf
                        </form>
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</header>

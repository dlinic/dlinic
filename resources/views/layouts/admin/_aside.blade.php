<!-- Sidebar menu-->
<div class="app-sidebar__overlay" data-toggle="sidebar"></div>

<aside class="app-sidebar">
    <div class="app-sidebar__user">
        <div>
            <p class="app-sidebar__user-name">{{ auth('web')->user()->name }}</p>
            <p class="app-sidebar__user-designation">{{ auth('web')->user()->email }}</p>
        </div>
    </div>

    <ul class="app-menu">

        <li><a class="app-menu__item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="app-menu__icon fa fa-home"></i>
                <span class="app-menu__label">{{ __('admins.home') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.admins.*') ? 'active' : '' }}" href="{{ route('admin.admins.index') }}"><i class="app-menu__icon fa fa-user"></i>
                <span class="app-menu__label">{{ __('admins.admins') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.specialties.*') ? 'active' : '' }}" href="{{ route('admin.specialties.index') }}"><i class="app-menu__icon fa fa-stethoscope"></i>
                <span class="app-menu__label">{{ __('specialties.specialties') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.features.*') ? 'active' : '' }}" href="{{ route('admin.features.index') }}"><i class="app-menu__icon fa fa-cubes"></i>
                <span class="app-menu__label">{{ __('features.features') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}"><i class="app-menu__icon fa fa-key"></i>
                <span class="app-menu__label">{{ __('permissions.permissions') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}"><i class="app-menu__icon fa fa-archive"></i>
                <span class="app-menu__label">{{ __('packages.packages') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.clinics.*') ? 'active' : '' }}" href="{{ route('admin.clinics.index') }}"><i class="app-menu__icon fa fa-hospital-o"></i>
                <span class="app-menu__label">{{ __('clinics.clinics') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.branches.*') ? 'active' : '' }}" href="{{ route('admin.branches.index') }}"><i class="app-menu__icon fa fa-map-marker"></i>
                <span class="app-menu__label">{{ __('branches.branches') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" href="{{ route('admin.subscriptions.index') }}"><i class="app-menu__icon fa fa-credit-card"></i>
                <span class="app-menu__label">{{ __('subscriptions.subscriptions') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.clinic-features.*') ? 'active' : '' }}" href="{{ route('admin.clinic-features.index') }}"><i class="app-menu__icon fa fa-flag"></i>
                <span class="app-menu__label">{{ __('features.clinic_feature_flags') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.clinic-apps.*') ? 'active' : '' }}" href="{{ route('admin.clinic-apps.index') }}"><i class="app-menu__icon fa fa-mobile"></i>
                <span class="app-menu__label">{{ __('apps.white_label_factory') }}</span></a></li>

        <li><a class="app-menu__item {{ request()->routeIs('admin.patient-payments.*') ? 'active' : '' }}" href="{{ route('admin.patient-payments.index') }}"><i class="app-menu__icon fa fa-money"></i>
                <span class="app-menu__label">{{ __('subscriptions.patient_payments') }}</span></a></li>
    </ul>
</aside>

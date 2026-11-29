@extends('layouts.admin.app')

@section('title')
{{ __('packages.show_package') }} - {{ $package->name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-archive"></i> {{ __('packages.packages') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.packages.index')<a href="{{ route('admin.packages.index') }}">{{ __('packages.packages') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ $package->name }}</a></li>
        </ul>
    </div>

    <div class="row">
        <!-- Package Details Summary -->
        <div class="col-md-12">
            <div class="tile">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="tile-title mb-0"><i class="fa fa-archive text-primary"></i> {{ $package->name }}</h3>
                    <div>
                        @adminRoute('admin.packages.edit')<a href="{{ route('admin.packages.edit', $package) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i> {{ __('packages.edit') }}</a>@endadminRoute
                        @adminRoute('admin.packages.index')<a href="{{ route('admin.packages.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> {{ __('packages.cancel') }}</a>@endadminRoute
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3">
                        <p><strong>{{ __('packages.price') }}:</strong> <span class="h4 text-success">{{ number_format($package->price, 2) }} {{ __('clinics.egp') }}</span></p>
                    </div>
                    <div class="col-md-3">
                        <p><strong>{{ __('packages.billing_cycle') }}:</strong>
                            <span class="badge {{ $package->billing_cycle === 'monthly' ? 'badge-info' : 'badge-primary' }}">
                                {{ $package->billing_cycle === 'monthly' ? __('packages.monthly') : __('packages.yearly') }}
                            </span>
                        </p>
                    </div>
                    <div class="col-md-3">
                        <p><strong>{{ __('packages.status') }}:</strong>
                            <span class="badge {{ $package->is_active ? 'badge-success' : 'badge-danger' }}">
                                {{ $package->is_active ? __('packages.active') : __('packages.inactive') }}
                            </span>
                        </p>
                    </div>
                    <div class="col-md-3">
                        <p><strong>{{ __('packages.clinics_count') }}:</strong> <span class="badge badge-secondary">{{ $billingsCount ?? $package->billings_count ?? $package->billings->count() }} {{ __('packages.clinics_unit') }}</span></p>
                    </div>
                    <div class="col-md-12 mt-2">
                        <p><strong>{{ __('packages.description') }}:</strong></p>
                        <div class="alert alert-light border">
                            {{ $package->description ?: '-' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Package Features List -->
        <div class="col-md-6">
            <div class="tile">
                <h4 class="tile-title"><i class="fa fa-cubes"></i> {{ __('packages.included_features') }}</h4>
                <div class="tile-body">
                    @if($package->features->count() > 0)
                    <ul class="list-group">
                        @foreach($package->features as $feature)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $feature->name }}</strong>
                                <small class="text-muted d-block"><code>{{ $feature->key }}</code></small>
                            </div>
                            <span class="badge {{ $feature->is_active ? 'badge-success' : 'badge-danger' }}">
                                {{ $feature->is_active ? __('packages.active') : __('packages.inactive') }}
                            </span>
                        </li>
                        @endforeach
                    </ul>
                    @else
                    <p class="text-muted mb-0">{{ __('packages.no_features') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Subscribed Clinics List -->
        <div class="col-md-6">
            <div class="tile">
                <h4 class="tile-title"><i class="fa fa-hospital-o"></i> {{ __('packages.subscribed_clinics') }}</h4>
                <div class="tile-body">
                    @php
                        $billingsList = $billings ?? $package->billings;
                    @endphp
                    @if($billingsList->count() > 0)
                    <ul class="list-group">
                        @foreach($billingsList as $billing)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $billing->clinic ? $billing->clinic->name : '-' }}</strong>
                                <small class="text-muted d-block">{{ $billing->clinic ? $billing->clinic->doctor_name : '-' }}</small>
                            </div>
                            <span class="badge badge-info">
                                {{ $billing->starts_at ? $billing->starts_at->format('Y-m-d') : '' }} / {{ $billing->ends_at ? $billing->ends_at->format('Y-m-d') : '' }}
                            </span>
                        </li>
                        @endforeach
                    </ul>
                    @if($billingsList instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $billingsList->links() }}
                        </div>
                    @endif
                    @else
                    <p class="text-muted mb-0">{{ __('packages.no_subscribed_clinics') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

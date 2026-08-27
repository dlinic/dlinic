@extends('layouts.admin.app')

@section('title')
{{ __('features.show') }} - {{ $feature->name }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-cubes"></i> {{ __('features.features') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.features.index') }}">{{ __('features.features') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">{{ $feature->name }}</a></li>
        </ul>
    </div>

    <!-- Feature Main Information Card -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-title-w-btn">
                    <h3 class="title"><i class="fa fa-info-circle"></i> {{ $feature->name }}</h3>
                    <p>
                        <a class="btn btn-dark icon-btn" href="{{ route('admin.features.edit', $feature) }}"><i class="fa fa-edit"></i> {{ __('features.edit') }}</a>
                        <a class="btn btn-secondary icon-btn" href="{{ route('admin.features.index') }}"><i class="fa fa-arrow-right"></i> {{ __('features.cancel') }}</a>
                    </p>
                </div>
                <div class="tile-body">
                    <div class="row">
                        <div class="col-md-3">
                            <p><strong>{{ __('features.name') }}:</strong> {{ $feature->name }}</p>
                        </div>
                        <div class="col-md-3">
                            <p><strong>{{ __('features.key') }}:</strong> <code>{{ $feature->key }}</code></p>
                        </div>
                        <div class="col-md-3">
                            <p><strong>{{ __('features.price') }}:</strong> {{ number_format($feature->price, 2) }} {{ __('clinics.egp') }}</p>
                        </div>
                        <div class="col-md-3">
                            <p><strong>{{ __('features.price_type') }}:</strong> 
                                <span class="badge {{ $feature->price_type === 'monthly' ? 'badge-info' : 'badge-warning' }}">
                                    {{ $feature->price_type === 'monthly' ? __('features.monthly') : __('features.one_time') }}
                                </span>
                            </p>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-3">
                            <p><strong>{{ __('features.status') }}:</strong> 
                                <span class="badge {{ $feature->is_active ? 'badge-success' : 'badge-danger' }}">
                                    {{ $feature->is_active ? __('features.active') : __('features.inactive') }}
                                </span>
                            </p>
                        </div>
                        <div class="col-md-9">
                            <p><strong>{{ __('features.description') }}:</strong> {{ $feature->description ?: '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Associated Packages -->
    <div class="row">
        <div class="col-md-6">
            <div class="tile">
                <h4 class="tile-title"><i class="fa fa-archive"></i> {{ __('features.associated_packages') }}</h4>
                <div class="tile-body">
                    @if($feature->packages->count() > 0)
                    <ul class="list-group">
                        @foreach($feature->packages as $package)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <strong>{{ $package->name }}</strong>
                            <span class="badge badge-primary badge-pill">{{ number_format($package->price, 2) }} {{ __('clinics.egp') }}</span>
                        </li>
                        @endforeach
                    </ul>
                    @else
                    <p class="text-muted mb-0">{{ __('features.no_packages') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Associated Clinics -->
        <div class="col-md-6">
            <div class="tile">
                <h4 class="tile-title"><i class="fa fa-hospital-o"></i> {{ __('features.associated_clinics') }}</h4>
                <div class="tile-body">
                    @if($feature->clinics->count() > 0)
                    <ul class="list-group">
                        @foreach($feature->clinics as $clinic)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $clinic->name }}</strong>
                                <small class="text-muted d-block">{{ $clinic->doctor_name }}</small>
                            </div>
                            <span class="badge {{ $clinic->pivot->is_enabled ? 'badge-success' : 'badge-secondary' }}">
                                {{ $clinic->pivot->is_enabled ? __('features.active') : __('features.inactive') }}
                            </span>
                        </li>
                        @endforeach
                    </ul>
                    @else
                    <p class="text-muted mb-0">{{ __('features.no_clinics') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

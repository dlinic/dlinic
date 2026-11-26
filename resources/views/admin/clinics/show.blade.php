@extends('layouts.admin.app')

@section('title')
{{ __('clinics.show_clinic') }} - {{ $clinic->name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-hospital-o"></i> {{ $clinic->name }}</h1>
            <p class="text-muted mb-0"><i class="fa fa-user-md"></i> {{ $clinic->doctor_name }} - <span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">{{ $clinic->name }}</a></li>
        </ul>
    </div>

    <!-- Header Actions -->
    <div class="mb-3 d-flex justify-content-between align-items-center">
        <div>
            <span class="badge {{ $clinic->status === 'active' ? 'badge-success' : 'badge-danger' }} p-2" style="font-size: 14px;">
                <i class="fa fa-circle"></i> {{ $clinic->status === 'active' ? __('clinics.active') : __('clinics.suspended') }}
            </span>
        </div>
        <div>
            <a href="{{ route('admin.clinics.edit', $clinic) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i> {{ __('clinics.edit') }}</a>
            <a href="{{ route('admin.clinics.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> {{ __('clinics.cancel') }}</a>
        </div>
    </div>

    <!-- Details Tabs Container -->
    <div class="tile">
        <div class="tile-body">
            <!-- Nav Tabs -->
            <ul class="nav nav-tabs border-bottom mb-4" id="clinicTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="overview-tab" data-toggle="tab" href="#overview" role="tab"><i class="fa fa-info-circle"></i> {{ __('clinics.tab_overview') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="branches-tab" data-toggle="tab" href="#branches" role="tab"><i class="fa fa-map-marker"></i> {{ __('clinics.tab_branches') }} ({{ $clinic->branches->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="staff-tab" data-toggle="tab" href="#staff" role="tab"><i class="fa fa-users"></i> {{ __('clinics.tab_staff') }} ({{ $clinic->staff->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="patients-tab" data-toggle="tab" href="#patients" role="tab"><i class="fa fa-user-plus"></i> {{ __('clinics.tab_patients') }} ({{ $clinic->patients->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="appointments-tab" data-toggle="tab" href="#appointments" role="tab"><i class="fa fa-calendar"></i> {{ __('clinics.tab_appointments') }} ({{ $clinic->appointments->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="features-tab" data-toggle="tab" href="#features" role="tab"><i class="fa fa-cubes"></i> {{ __('clinics.tab_features') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="subscription-tab" data-toggle="tab" href="#subscription" role="tab"><i class="fa fa-credit-card"></i> {{ __('clinics.tab_subscription') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="payment-gateway-tab" data-toggle="tab" href="#payment-gateway" role="tab"><i class="fa fa-money"></i> {{ __('clinics.payment_gateway_tab') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="app-tab" data-toggle="tab" href="#app" role="tab"><i class="fa fa-mobile fa-lg"></i> {{ __('clinics.tab_app') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="activity-tab" data-toggle="tab" href="#activity" role="tab"><i class="fa fa-history"></i> {{ __('clinics.tab_activity') }}</a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="clinicTabsContent">

                <!-- Tab 1: Overview -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-user-md"></i> {{ __('clinics.doctor_owner_info') }}</h5>
                            <table class="table table-striped table-bordered">
                                <tr><th>{{ __('clinics.doctor_name') }}:</th><td><strong>{{ $clinic->doctor_name }}</strong></td></tr>
                                <tr><th>{{ __('clinics.doctor_phone') }}:</th><td><dir dir="ltr" class="text-right">{{ $clinic->doctor_phone }}</dir></td></tr>
                                <tr><th>{{ __('clinics.doctor_email') }}:</th><td>{{ $clinic->doctor_email ?: '-' }}</td></tr>
                            </table>
                        </div>

                        <div class="col-md-6">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-building"></i> {{ __('clinics.clinic_info') }}</h5>
                            <table class="table table-striped table-bordered">
                                <tr><th>{{ __('clinics.name') }}:</th><td><strong>{{ $clinic->name }}</strong></td></tr>
                                <tr><th>{{ __('clinics.specialty') }}:</th><td><span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></td></tr>
                                <tr><th>{{ __('clinics.visual_identity') }}</th>
                                    <td>
                                        <span class="badge p-2 text-white" style="background-color: {{ $clinic->primary_color }};">{{ __('clinics.primary_color_label') }} ({{ $clinic->primary_color }})</span>
                                        @if($clinic->secondary_color)
                                            <span class="badge p-2 text-dark border" style="background-color: {{ $clinic->secondary_color }};">{{ __('clinics.secondary_color_label') }} ({{ $clinic->secondary_color }})</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr><th>{{ __('clinics.app_type') }}:</th>
                                    <td>
                                        <span class="badge {{ $clinic->app_type === 'workspace' ? 'badge-secondary' : 'badge-primary' }}">
                                            {{ $clinic->app_type === 'workspace' ? __('clinics.workspace') : __('clinics.white_label') }}
                                        </span>
                                        @if($clinic->app_type === 'workspace' && $clinic->workspace_qr_token)
                                            <div class="mt-1 small text-muted">
                                                <i class="fa fa-qrcode"></i> {{ __('clinics.qr_token') }}<code>{{ $clinic->workspace_qr_token }}</code>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr><th>{{ __('clinics.created_at') }}:</th><td>{{ $clinic->created_at ? $clinic->created_at->format('Y-m-d H:i') : '-' }}</td></tr>
                            </table>
                        </div>

                        <div class="col-md-12 mt-3">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-align-right"></i> {{ __('clinics.description') }}</h5>
                            <div class="alert alert-light border">
                                {{ $clinic->description ?: __('clinics.no_records') }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Branches -->
                <div class="tab-pane fade" id="branches" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-primary mb-0"><i class="fa fa-map-marker"></i> {{ __('clinics.branches_list') }}</h5>
                        <a href="{{ route('admin.branches.create', ['clinic_id' => $clinic->id, 'redirect_to_clinic' => 1]) }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> {{ __('branches.create_new') }}
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('clinics.branch_name') }}</th>
                                    <th>{{ __('clinics.phone_number') }}</th>
                                    <th>{{ __('clinics.address') }}</th>
                                    <th>{{ __('clinics.status') }}</th>
                                    <th>{{ __('clinics.map_location') }}</th>
                                    <th>{{ __('clinics.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($clinic->branches as $branch)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><strong>{{ $branch->name }}</strong></td>
                                    <td><dir dir="ltr" class="text-right d-inline-block">{{ $branch->phone ?: '-' }}</dir></td>
                                    <td>{{ $branch->address ?: '-' }}</td>
                                    <td>
                                        <span class="badge {{ $branch->status === 'active' ? 'badge-success' : 'badge-danger' }}">
                                            {{ $branch->status === 'active' ? __('branches.active') : __('branches.inactive') }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($branch->google_maps_url)
                                            <a href="{{ $branch->google_maps_url }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-map-pin"></i> {{ __('clinics.btn_map') }}
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.branches.show', $branch) }}" class="btn btn-sm btn-info" title="{{ __('clinics.show') }}"><i class="fa fa-eye"></i></a>
                                        <a href="{{ route('admin.branches.edit', $branch) }}" class="btn btn-sm btn-dark" title="{{ __('clinics.edit') }}"><i class="fa fa-edit"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted p-4">{{ __('clinics.no_branches') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 3: Staff -->
                <div class="tab-pane fade" id="staff" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-users"></i> {{ __('clinics.staff_list') }}</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('clinics.staff_name') }}</th>
                                <th>{{ __('clinics.staff_type') }}</th>
                                <th>{{ __('clinics.doctor_phone') }}</th>
                                <th>{{ __('clinics.doctor_email') }}</th>
                                <th>{{ __('clinics.staff_role') }}</th>
                                <th>{{ __('clinics.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->staff as $member)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $member->name }}</strong></td>
                                <td>
                                    <span class="badge {{ $member->staff_type === 'doctor' ? 'badge-primary' : ($member->staff_type === 'nurse' ? 'badge-info' : 'badge-secondary') }}">
                                        {{ $member->staff_type === 'doctor' ? __('clinics.staff_doctor') : ($member->staff_type === 'nurse' ? __('clinics.staff_nurse') : __('clinics.staff_coordinator')) }}
                                    </span>
                                </td>
                                <td>{{ $member->phone }}</td>
                                <td>{{ $member->email ?: '-' }}</td>
                                <td><span class="badge badge-dark">{{ $member->role ? $member->role->name : '-' }}</span></td>
                                <td>
                                    <span class="badge {{ $member->is_active ? 'badge-success' : 'badge-danger' }}">
                                        {{ $member->is_active ? __('clinics.active') : __('clinics.suspended') }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted">{{ __('clinics.no_staff') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 4: Patients -->
                <div class="tab-pane fade" id="patients" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-user-plus"></i> {{ __('clinics.patients_list') }}</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('clinics.patient_name') }}</th>
                                <th>{{ __('clinics.patient_phone') }}</th>
                                <th>{{ __('clinics.patient_gender') }}</th>
                                <th>{{ __('clinics.registration_date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->patients as $patient)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $patient->name }}</strong></td>
                                <td>{{ $patient->phone }}</td>
                                <td>{{ $patient->gender === 'male' ? __('clinics.gender_male') : __('clinics.gender_female') }}</td>
                                <td>{{ $patient->created_at ? $patient->created_at->format('Y-m-d') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">{{ __('clinics.no_patients') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 5: Appointments -->
                <div class="tab-pane fade" id="appointments" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-calendar"></i> {{ __('clinics.appointments_history') }}</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('clinics.appointment_patient') }}</th>
                                <th>{{ __('clinics.appointment_date') }}</th>
                                <th>{{ __('clinics.appointment_time') }}</th>
                                <th>{{ __('clinics.appointment_type') }}</th>
                                <th>{{ __('clinics.appointment_status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->appointments as $appointment)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $appointment->patient ? $appointment->patient->name : '-' }}</strong></td>
                                <td>{{ $appointment->appointment_date }}</td>
                                <td>{{ $appointment->start_time }}</td>
                                <td><span class="badge badge-light border">{{ $appointment->type }}</span></td>
                                <td><span class="badge badge-info">{{ $appointment->status }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted">{{ __('clinics.no_appointments') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 6: Features -->
                <div class="tab-pane fade" id="features" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-cubes"></i> {{ __('clinics.manage_feature_flags') }}</h5>
                    <p class="text-muted">{{ __('clinics.feature_flags_desc') }}</p>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('clinics.feature_name') }}</th>
                                <th>{{ __('clinics.feature_key') }}</th>
                                <th>{{ __('clinics.price_at_activation') }}</th>
                                <th>{{ __('clinics.status_in_clinic') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allFeatures as $feature)
                            @php
                                $clinicFeature = $clinic->clinicFeatures->where('feature_id', $feature->id)->first();
                                $isEnabled = $clinicFeature ? $clinicFeature->is_enabled : false;
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $feature->name }}</strong></td>
                                <td><code>{{ $feature->key }}</code></td>
                                <td>{{ number_format($clinicFeature ? $clinicFeature->price : $feature->price, 2) }} {{ __('clinics.egp') }}</td>
                                <td>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input feature-toggle" 
                                               id="featureSwitch-{{ $feature->id }}" 
                                               data-feature-id="{{ $feature->id }}" 
                                               {{ $isEnabled ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="featureSwitch-{{ $feature->id }}" style="cursor: pointer;">
                                            <span class="badge {{ $isEnabled ? 'badge-success' : 'badge-secondary' }}" id="featureBadge-{{ $feature->id }}">
                                                {{ $isEnabled ? __('features.enabled') : __('features.disabled') }}
                                            </span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Tab 7: Subscription & Billing -->
                <div class="tab-pane fade" id="subscription" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-primary mb-0"><i class="fa fa-credit-card"></i> {{ __('clinics.subscriptions_and_invoices') }}</h5>
                        <button type="button" class="btn btn-warning btn-sm open-package-modal" data-slug="{{ $clinic->slug }}" data-name="{{ $clinic->name }}">
                            <i class="fa fa-cubes"></i> {{ __('clinics.btn_package') }}
                        </button>
                    </div>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('clinics.subscribed_package') }}</th>
                                <th>{{ __('clinics.amount') }}</th>
                                <th>{{ __('clinics.billing_cycle') }}</th>
                                <th>{{ __('clinics.subscription_start') }}</th>
                                <th>{{ __('clinics.subscription_end') }}</th>
                                <th>{{ __('clinics.payment_status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->billings as $billing)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $billing->package ? $billing->package->name : '-' }}</strong></td>
                                <td>{{ number_format($billing->amount, 2) }} {{ __('clinics.egp') }}</td>
                                <td><span class="badge badge-info">{{ $billing->billing_cycle === 'yearly' ? __('packages.yearly') : __('packages.monthly') }}</span></td>
                                <td>{{ $billing->starts_at }}</td>
                                <td>{{ $billing->ends_at }}</td>
                                <td><span class="badge badge-success">{{ $billing->payment_status }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted">{{ __('clinics.no_subscriptions') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 8: Application -->
                <div class="tab-pane fade" id="app" role="tabpanel">
                    @if($clinic->app_type === 'workspace')
                        <h5 class="text-primary mb-3"><i class="fa fa-qrcode fa-lg"></i> {{ __('clinics.workspace_qr_token') }}</h5>
                        
                        @if($clinic->status === 'active')
                            <div class="row mb-4">
                                <div class="col-md-4 text-center">
                                    <div class="p-3 bg-white border rounded d-inline-block shadow-sm" id="qr-container">
                                        {!! app(\App\Services\Admin\WorkspaceService::class)->buildQrImageSvg($clinic) !!}
                                        <div class="mt-2 pt-2 border-top text-center">
                                            <small class="text-muted d-block" style="font-size: 11px;">{{ __('clinics.workspace_short_code') }}</small>
                                            <h4 class="font-weight-bold text-primary mb-0" style="letter-spacing: 2px; font-size: 20px;">{{ $clinic->workspace_short_code }}</h4>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="printQr()">
                                            <i class="fa fa-print"></i> {{ __('clinics.print_qr_code') }}
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="alert alert-info">
                                        <h5><i class="fa fa-info-circle"></i> {{ __('clinics.guide_title') }}</h5>
                                        <ul class="mb-0 pr-3 mt-2" style="list-style-type: arabic-indic;">
                                            <li>{{ __('clinics.guide_step_1') }}</li>
                                            <li>{!! __('clinics.guide_step_2', ['code' => $clinic->workspace_short_code]) !!}</li>
                                            <li>{{ __('clinics.guide_step_3') }}</li>
                                        </ul>
                                    </div>

                                    <div class="card border-warning mt-3">
                                        <div class="card-header bg-warning text-dark font-weight-bold">
                                            <i class="fa fa-refresh"></i> {{ __('clinics.regenerate_qr_btn') }}
                                        </div>
                                        <div class="card-body">
                                            <p class="text-muted small mb-2">
                                                {{ __('clinics.regenerate_qr_warning') }}
                                                <strong>{{ __('branches.notes') }}:</strong> {{ __('clinics.regenerate_qr_note') }}
                                            </p>
                                            <form action="{{ route('admin.clinics.regenerate-qr-token', $clinic) }}" method="POST" onsubmit="return confirm('{{ __('clinics.regenerate_qr_confirm') }}');">
                                                @csrf
                                                <button type="submit" class="btn btn-warning font-weight-bold btn-sm">
                                                    <i class="fa fa-refresh"></i> {{ __('clinics.regenerate_qr_submit') }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <div class="card border-primary mt-3">
                                        <div class="card-header bg-primary text-white font-weight-bold">
                                            <i class="fa fa-pencil"></i> {{ __('clinics.custom_short_code_label') }}
                                        </div>
                                        <div class="card-body">
                                            <p class="text-muted small mb-3">
                                                {{ __('clinics.custom_short_code_desc') }}
                                            </p>
                                            <form action="{{ route('admin.clinics.update-short-code', $clinic) }}" method="POST">
                                                @csrf
                                                <div class="input-group">
                                                    <input type="text" name="workspace_short_code" class="form-control form-control-sm @error('workspace_short_code') is-invalid @enderror" value="{{ old('workspace_short_code', $clinic->workspace_short_code) }}" required>
                                                    <div class="input-group-append">
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            <i class="fa fa-save"></i> {{ __('clinics.custom_short_code_submit') }}
                                                        </button>
                                                    </div>
                                                </div>
                                                @error('workspace_short_code')
                                                    <span class="invalid-feedback d-block" role="alert">
                                                        <strong>{{ $message }}</strong>
                                                    </span>
                                                @enderror
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-danger">
                                <i class="fa fa-exclamation-triangle"></i> <strong>{{ __('clinics.clinic_suspended_qr_title') }}</strong> 
                                {{ __('clinics.clinic_suspended_qr_warning') }}
                            </div>
                        @endif
                    @else
                        <h5 class="text-primary mb-3"><i class="fa fa-mobile fa-lg"></i> {{ __('clinics.app_settings_status') }}</h5>
                        @if($clinic->app)
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th>{{ __('clinics.app_name') }}</th><td><strong>{{ $clinic->app->app_name }}</strong></td></tr>
                                    <tr><th>{{ __('clinics.build_status') }}</th><td><span class="badge badge-warning">{{ $clinic->app->status }}</span></td></tr>
                                    <tr><th>{{ __('clinics.android_package') }}</th><td><code>{{ $clinic->app->android_package_name ?: __('clinics.under_prep') }}</code></td></tr>
                                    <tr><th>iOS Bundle ID:</th><td><code>{{ $clinic->app->ios_bundle_id ?: __('clinics.under_prep') }}</code></td></tr>
                                </table>
                            </div>
                        </div>
                        @else
                        <p class="text-muted">{{ __('clinics.no_app_build_data') }}</p>
                        @endif
                    @endif

                    <div class="row mt-4">
                        <div class="col-md-8">
                            <div class="card border-danger">
                                <div class="card-header bg-danger text-white font-weight-bold">
                                    <i class="fa fa-exclamation-triangle"></i> {{ __('clinics.sensitive_zone') }}
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">{{ __('clinics.current_app_type_is') }} 
                                        <strong>{{ $clinic->app_type === 'workspace' ? __('clinics.workspace') : __('clinics.white_label') }}</strong>.
                                    </p>
                                    @if($clinic->app_type === 'white_label')
                                        <div class="alert alert-warning">
                                            <strong><i class="fa fa-info-circle"></i> {{ __('clinics.warning_convert_workspace_title') }}</strong>
                                            {{ __('clinics.warning_convert_workspace') }}
                                        </div>
                                    @else
                                        <div class="alert alert-warning">
                                            <strong><i class="fa fa-info-circle"></i> {{ __('clinics.warning_convert_whitelabel_title') }}</strong>
                                            {{ __('clinics.warning_convert_whitelabel') }}
                                        </div>
                                    @endif
                                    
                                    <form action="{{ route('admin.clinics.change-app-type', $clinic) }}" method="POST" class="mt-3">
                                        @csrf
                                        <div class="custom-control custom-checkbox mb-3">
                                            <input type="checkbox" class="custom-control-input" id="confirmAppTypeChange" name="confirm_app_type_change" value="1" required>
                                            <label class="custom-control-label text-danger font-weight-bold" for="confirmAppTypeChange" style="cursor: pointer;">
                                                {{ __('clinics.acknowledge_sensitive') }}
                                            </label>
                                        </div>
                                        <button type="submit" class="btn btn-danger font-weight-bold">
                                            <i class="fa fa-exchange"></i> {{ __('clinics.btn_convert_app_type') }} {{ $clinic->app_type === 'white_label' ? __('clinics.workspace') : __('clinics.white_label') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 9: Activity Log -->
                <div class="tab-pane fade" id="activity" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-history"></i> {{ __('clinics.sensitive_actions') }}</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('clinics.activity_action') }}</th>
                                <th>{{ __('clinics.activity_description') }}</th>
                                <th>{{ __('clinics.activity_user') }}</th>
                                <th>{{ __('clinics.activity_date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->activityLogs as $log)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->description }}</td>
                                <td>{{ $log->causer ? $log->causer->name : __('clinics.system') }}</td>
                                <td>{{ $log->created_at ? $log->created_at->format('Y-m-d H:i') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">{{ __('clinics.no_activities') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab: Paymob account per doctor -->
                <div class="tab-pane fade" id="payment-gateway" role="tabpanel">
                    @php
                        $hasOnlinePaymentFeature = $clinic->relationLoaded('clinicFeatures')
                            ? $clinic->clinicFeatures->contains(fn ($cf) => $cf->is_enabled && ($cf->feature?->key === 'online-payments'))
                            : $clinic->hasFeature('online-payments');
                        $doctorsList = $clinic->staff->where('staff_type', 'doctor');
                        $selectedDoctorId = request('doctor_id');
                        if (!$selectedDoctorId || !$doctorsList->contains('id', (int) $selectedDoctorId)) {
                            $selectedDoctorId = $doctorsList->first()?->id;
                        }
                        $paymobGateway = $selectedDoctorId
                            ? \Modules\Payment\Models\ClinicPaymentGateway::where('clinic_id', $clinic->id)->where('clinic_staff_id', $selectedDoctorId)->where('gateway_name', 'paymob')->first()
                            : null;
                        $paymobExtra = $paymobGateway?->extra_settings ?? [];
                        $paymobCallbackUrls = collect([
                            'card' => ['label' => 'Card', 'setting' => 'sandbox_integration_id_card'],
                            'wallet' => ['label' => 'Wallet', 'setting' => 'sandbox_integration_id_wallet'],
                            'cash' => ['label' => 'Cash', 'setting' => 'sandbox_integration_id_cash'],
                        ])->map(function (array $channel) use ($paymobExtra, $clinic) {
                            $integrationId = $paymobExtra[$channel['setting']] ?? null;
                            if ((! is_string($integrationId) && ! is_int($integrationId)) || ! ctype_digit((string) $integrationId)) {
                                return null;
                            }

                            return [
                                'label' => $channel['label'],
                                'integration_id' => (string) $integrationId,
                                'processed_url' => route('payments.paymob.clinic-webhook-by-integration', [
                                    'clinic_id' => $clinic->id,
                                    'integration_id' => $integrationId,
                                ]),
                                'response_url' => route('payments.paymob.clinic-response-by-integration', [
                                    'clinic_id' => $clinic->id,
                                    'integration_id' => $integrationId,
                                ]),
                            ];
                        })->filter()->values();
                    @endphp

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <h5 class="text-primary mb-0"><i class="fa fa-credit-card"></i> {{ __('clinics.payment_gateway_settings') }}</h5>
                                <div>
                                    @if($hasOnlinePaymentFeature)
                                        <span class="badge badge-success p-2"><i class="fa fa-check-circle"></i> {{ __('clinics.online_payment_enabled_in_package') }}</span>
                                    @else
                                        <span class="badge badge-warning p-2"><i class="fa fa-exclamation-triangle"></i> {{ __('clinics.online_payment_not_enabled_in_package') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if(!$hasOnlinePaymentFeature)
                            <div class="col-md-12">
                                <div class="alert alert-warning border border-warning shadow-sm">
                                    <h5 class="alert-heading"><i class="fa fa-lock"></i> {{ __('clinics.feature_locked_title') }}</h5>
                                    <p class="mb-2">{!! __('clinics.feature_locked_desc') !!}</p>
                                    <hr>
                                    <p class="mb-0">{!! __('clinics.feature_locked_action', ['feature' => '<code>online-payments</code>', 'tab' => '<a href="#features" data-toggle="tab" class="btn btn-sm btn-outline-primary ml-2 mr-2">' . __('clinics.additional_features_tab') . '</a>']) !!}</p>
                                </div>
                            </div>
                        @else
                            <div class="col-md-8">
                                <!-- Navigation Pills for Gateways -->
                                <ul class="nav nav-pills mb-3 bg-light p-2 rounded border" id="gatewayPills" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active font-weight-bold" id="pill-paymob-tab" data-toggle="pill" href="#pill-paymob" role="tab">
                                            <i class="fa fa-credit-card"></i> بوابة Paymob (بطاقات ومحافظ إلكترونية)
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content" id="gatewayPillsContent">
                                    {{-- Legacy Moyasar UI is intentionally not rendered; this product uses Paymob only. --}}
                                    {{-- <!-- 1. MOYASAR TAB -->
                                    <div class="tab-pane fade d-none" id="pill-moyasar" role="tabpanel">
                                        <div class="tile shadow-sm border p-4">
                                            <form method="POST" action="{{ route('admin.clinics.payment-gateway.update', $clinic) }}">
                                                @csrf
                                                <input type="hidden" name="gateway_name" value="moyasar">

                                                <!-- Doctor Scope Selector -->
                                                <div class="form-group row align-items-center border-bottom pb-3">
                                                    <label class="col-sm-4 col-form-label font-weight-bold">تطبيق الإعدادات على:</label>
                                                    <div class="col-sm-8">
                                                        <select name="clinic_staff_id" id="moyasar_doctor_id" class="form-control">
                                                            <option value="">كافة العيادة (الإعداد العام الافتراضي)</option>
                                                            @foreach($doctorsList as $doc)
                                                                <option value="{{ $doc->id }}" @selected($selectedDoctorId == $doc->id)>
                                                                    حساب الطبيب: {{ $doc->name }} ({{ $doc->specialty ?: 'طبيب' }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <small class="form-text text-muted">يمكن لكل طبيب ربط حسابه البنكي وبوابته الخاصة في Moyasar بشكل مستقل.</small>
                                                    </div>
                                                </div>

                                                <!-- Gateway Active Toggle -->
                                                <div class="form-group row align-items-center border-bottom pb-3">
                                                    <label class="col-sm-4 col-form-label font-weight-bold">حالة البوابة للمرضى:</label>
                                                    <div class="col-sm-8">
                                                        <div class="toggle-flip">
                                                            <label class="mb-0">
                                                                <input type="checkbox" name="is_active" value="1" {{ ($moyasarGateway && $moyasarGateway->is_active) ? 'checked' : '' }}>
                                                                <span class="flip-indecator" data-toggle-on="{{ __('clinics.enabled_label') }}" data-toggle-off="{{ __('clinics.disabled_label') }}"></span>
                                                            </label>
                                                        </div>
                                                        <small class="form-text text-muted">تفعيل أو إيقاف السداد عبر Moyasar عند حجز المواعيد.</small>
                                                    </div>
                                                </div>

                                                <!-- Moyasar Secret Key -->
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Moyasar Secret Key (sk_live_... / sk_test_...): <span class="text-danger">*</span></label>
                                                    <input type="password" name="api_key" id="moyasar_api_key" class="form-control" placeholder="sk_live_... أو sk_test_..." value="{{ $moyasarGateway ? $moyasarGateway->api_key : '' }}">
                                                    <small class="form-text text-muted">يُحفظ المفتاح مشفراً بأعلى معايير الأمان (AES-256).</small>
                                                </div>

                                                <!-- Moyasar Publishable Key -->
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Moyasar Publishable Key (pk_live_... / pk_test_...):</label>
                                                    <input type="text" name="publishable_key" id="moyasar_publishable_key" class="form-control" placeholder="pk_live_... أو pk_test_..." value="{{ $moyasarGateway ? $moyasarGateway->publishable_key : '' }}">
                                                    <small class="form-text text-muted">المفتاح العام المستخدم لتوليد معاملات Apple Pay ومدى في تطبيق المريض.</small>
                                                </div>

                                                <div class="form-group">
                                                    <label class="font-weight-bold">العملة الافتراضية:</label>
                                                    <input type="text" name="currency" class="form-control" value="{{ $moyasarGateway ? $moyasarGateway->currency : 'SAR' }}" placeholder="SAR">
                                                </div>

                                                <!-- Enabled Payment Methods Checkboxes -->
                                                @php
                                                    $moyasarMethods = $moyasarGateway ? $moyasarGateway->enabled_methods : ['mada', 'creditcard', 'applepay', 'stcpay', 'sadad'];
                                                @endphp
                                                <div class="form-group border-top pt-3">
                                                    <label class="font-weight-bold mb-2">قنوات الدفع المفعلة لدى الطبيب / العيادة:</label>
                                                    <div class="row">
                                                        <div class="col-md-6 mb-2">
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" name="enabled_methods[]" value="mada" class="custom-control-input" id="method_mada" @checked(in_array('mada', $moyasarMethods, true))>
                                                                <label class="custom-control-label font-weight-bold text-dark" for="method_mada">
                                                                    <i class="fa fa-credit-card text-success"></i> بطاقة مدى البنكية (Mada)
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" name="enabled_methods[]" value="applepay" class="custom-control-input" id="method_applepay" @checked(in_array('applepay', $moyasarMethods, true))>
                                                                <label class="custom-control-label font-weight-bold text-dark" for="method_applepay">
                                                                    <i class="fa fa-apple text-dark"></i> أبل باي (Apple Pay)
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" name="enabled_methods[]" value="creditcard" class="custom-control-input" id="method_creditcard" @checked(in_array('creditcard', $moyasarMethods, true))>
                                                                <label class="custom-control-label font-weight-bold text-dark" for="method_creditcard">
                                                                    <i class="fa fa-cc-visa text-primary"></i> بطاقات ائتمانية (Visa / Mastercard)
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" name="enabled_methods[]" value="stcpay" class="custom-control-input" id="method_stcpay" @checked(in_array('stcpay', $moyasarMethods, true))>
                                                                <label class="custom-control-label font-weight-bold text-dark" for="method_stcpay">
                                                                    <i class="fa fa-mobile text-purple"></i> إس تي سي باي (STC Pay)
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-2">
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" name="enabled_methods[]" value="sadad" class="custom-control-input" id="method_sadad" @checked(in_array('sadad', $moyasarMethods, true))>
                                                                <label class="custom-control-label font-weight-bold text-dark" for="method_sadad">
                                                                    <i class="fa fa-file-text-o text-warning"></i> نظام سداد للمدفوعات (SADAD)
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                                    <button type="button" id="btn-test-moyasar-connection" class="btn btn-outline-info">
                                                        <i class="fa fa-bolt"></i> فحص الاتصال بسيرفرات Moyasar
                                                    </button>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fa fa-save"></i> حفظ إعدادات بوابة Moyasar
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>

                                    --}}
                                    <!-- 2. PAYMOB TAB -->
                                    <div class="tab-pane fade show active" id="pill-paymob" role="tabpanel">
                                        <div class="tile shadow-sm border p-4">
                                            <form method="POST" action="{{ route('admin.clinics.payment-gateway.update', $clinic) }}">
                                                @csrf
                                                <input type="hidden" name="gateway_name" value="paymob">
                                                <input type="hidden" name="clinic_staff_id" value="{{ $selectedDoctorId }}">

                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="paymob_doctor_selector">حساب الطبيب</label>
                                                    <select id="paymob_doctor_selector" class="form-control" onchange="if(this.value){window.location.href='{{ route('admin.clinics.show', $clinic) }}?doctor_id='+this.value+'#payment-gateway'}">
                                                        @foreach($doctorsList as $doc)
                                                            <option value="{{ $doc->id }}" @selected((int) $selectedDoctorId === (int) $doc->id)>{{ $doc->name }} ({{ $doc->specialty ?: 'طبيب' }})</option>
                                                        @endforeach
                                                    </select>
                                                    <small class="form-text text-muted">بيانات Paymob مستقلة لهذا الطبيب ولا تُشارك مع طبيب آخر أو إعداد العيادة.</small>
                                                </div>

                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="paymob_mode">بيئة Paymob</label>
                                                    <select name="mode" id="paymob_mode" class="form-control" required>
                                                        <option value="">اختر البيئة صراحةً</option>
                                                        <option value="sandbox_test" @selected(($paymobExtra['mode'] ?? '') === 'sandbox_test')>Sandbox لدى Paymob</option>
                                                    </select>
                                                </div>

                                                <div class="form-group row align-items-center border-bottom pb-3">
                                                    <label class="col-sm-4 col-form-label font-weight-bold">{{ __('clinics.gateway_status_for_patients') }}</label>
                                                    <div class="col-sm-8">
                                                        <div class="toggle-flip">
                                                            <label class="mb-0">
                                                                <input type="checkbox" name="is_active" value="1" {{ ($paymobGateway && $paymobGateway->is_active) ? 'checked' : '' }}>
                                                                <span class="flip-indecator" data-toggle-on="{{ __('clinics.enabled_label') }}" data-toggle-off="{{ __('clinics.disabled_label') }}"></span>
                                                            </label>
                                                        </div>
                                                        <small class="form-text text-muted">يبدأ الحساب متوقفاً؛ اختبر بيانات Sandbox أولاً، ثم فعّله. أي تعديل على بيانات الربط يلغي اعتماد الاختبار.</small>
                                                    </div>
                                                </div>

                                                <div class="alert alert-info py-2">
                                                    إصدار Android الجاري اعتماده يقبل حسابات Paymob Sandbox المنفصلة لكل طبيب فقط. تُحفظ المفاتيح على الخادم مشفّرة ولا تُرسل إلى التطبيق.
                                                </div>

                                                <details class="border rounded p-3 mb-3">
                                                    <summary class="font-weight-bold">بيانات Sandbox المنفصلة لهذا الطبيب</summary>
                                                    <div class="row mt-3">
                                                         <div class="col-md-6 form-group">
                                                             <label>Sandbox API Key</label>
                                                             <input type="password" name="sandbox_api_key" class="form-control" autocomplete="new-password" placeholder="مفتاح محفوظ؛ اتركه فارغاً للاحتفاظ">
                                                         </div>
                                                         <div class="col-md-6 form-group">
                                                             <label>Sandbox Secret Key</label>
                                                             <input type="password" name="sandbox_secret_key" class="form-control" autocomplete="new-password" placeholder="egy_sk_test_...">
                                                         </div>
                                                         <div class="col-md-6 form-group">
                                                             <label>Sandbox Public Key</label>
                                                             <input type="password" name="sandbox_public_key" class="form-control" autocomplete="new-password" placeholder="egy_pk_test_...">
                                                         </div>
                                                         <div class="col-md-6 form-group">
                                                             <label>Sandbox HMAC Secret</label>
                                                             <input type="password" name="sandbox_hmac_secret" class="form-control" autocomplete="new-password" placeholder="سر محفوظ؛ اتركه فارغاً للاحتفاظ">
                                                         </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>Sandbox Card Integration ID</label>
                                                            <input type="text" name="sandbox_integration_id_card" class="form-control" value="{{ $paymobExtra['sandbox_integration_id_card'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>Sandbox Wallet Integration ID</label>
                                                            <input type="text" name="sandbox_integration_id_wallet" class="form-control" value="{{ $paymobExtra['sandbox_integration_id_wallet'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                             <label>Sandbox Cash Integration ID</label>
                                                            <input type="text" name="sandbox_integration_id_cash" class="form-control" value="{{ $paymobExtra['sandbox_integration_id_cash'] ?? '' }}">
                                                            <small class="form-text text-muted">قناة Paymob النقدية تحتاج اختبار تكاملها بشكل مستقل.</small>
                                                        </div>
                                                    </div>
                                                </details>

                                                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                                    <button type="button" id="btn-test-paymob-connection" class="btn btn-outline-info">
                                                        <i class="fa fa-bolt"></i> {{ __('clinics.test_connection') }}
                                                    </button>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fa fa-save"></i> {{ __('clinics.save_gateway_settings') }}
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="tile bg-light border shadow-sm p-4">
                                    <h6 class="font-weight-bold text-dark mb-3"><i class="fa fa-info-circle text-primary"></i> روابط Paymob لكل تكامل</h6>

                                    @forelse($paymobCallbackUrls as $callback)
                                        <div class="border rounded p-2 mb-3">
                                            <strong>{{ $callback['label'] }} — Integration {{ $callback['integration_id'] }}</strong>
                                            <label class="small font-weight-bold text-muted mt-2">Integration Processed Callback URL (POST)</label>
                                            <div class="input-group mb-2">
                                                <input type="text" class="form-control form-control-sm text-left font-mono" readonly value="{{ $callback['processed_url'] }}" dir="ltr">
                                                <div class="input-group-append">
                                                    <button class="btn btn-sm btn-secondary" type="button" onclick="navigator.clipboard.writeText(this.closest('.input-group').querySelector('input').value); if (typeof toastr !== 'undefined') toastr.success('{{ __('clinics.webhook_copied') }}');">
                                                        <i class="fa fa-copy"></i> {{ __('clinics.copy_btn') }}
                                                    </button>
                                                </div>
                                            </div>
                                            <label class="small font-weight-bold text-muted">Integration Response Callback URL (GET)</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control form-control-sm text-left font-mono" readonly value="{{ $callback['response_url'] }}" dir="ltr">
                                                <div class="input-group-append">
                                                    <button class="btn btn-sm btn-secondary" type="button" onclick="navigator.clipboard.writeText(this.closest('.input-group').querySelector('input').value); if (typeof toastr !== 'undefined') toastr.success('{{ __('clinics.webhook_copied') }}');">
                                                        <i class="fa fa-copy"></i> {{ __('clinics.copy_btn') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="alert alert-warning py-2 small">أدخل واحفظ أرقام تكامل Sandbox للطبيب أولاً لعرض روابط Callback الخاصة بكل تكامل.</div>
                                    @endforelse

                                    <div class="alert alert-info py-2 small mb-0">
                                        <i class="fa fa-lightbulb-o"></i> <strong>{{ __('clinics.important_notes') }}</strong>
                                        <ul class="mb-0 pr-3 mt-1">
                                            <li>{{ __('clinics.note_cash_always_available') }}</li>
                                            <li>إنشاء جلسة الدفع لا يحتاج روابط callback في الطلب. لاختبار التسوية النهائية، انسخ رابط POST إلى Integration Processed Callback URL ورابط GET إلى Integration Response Callback URL في التكامل المطابق بعد إتاحة الخادم على HTTPS عام.</li>
                                            <li>يجب أن يكون النطاق متاحاً عبر HTTPS من Paymob؛ عناوين localhost لا تستقبل callbacks.</li>
                                            <li>كل موعد يستخدم حساب Paymob الخاص بالطبيب المحدد.</li>
                                            <li>لا تُشارك بيانات الاعتماد بين الأطباء أو مع إعداد العيادة.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Package Change Preview Modal -->
    <div class="modal fade" id="packageChangeModal" tabindex="-1" role="dialog" aria-labelledby="packageChangeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="packageChangeModalLabel"><i class="fa fa-cubes"></i> {{ __('clinics.change_package_title') }}<span id="modalClinicName"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="packageChangeForm">
                        @csrf
                        <input type="hidden" id="modalClinicSlug" name="clinic_slug">

                        <div class="form-group">
                            <label for="selectNewPackage" class="font-weight-bold">{{ __('clinics.select_new_package') }}</label>
                            <select id="selectNewPackage" name="package_id" class="form-control" required>
                                <option value="">{{ __('clinics.select_new_package_placeholder') }}</option>
                                @foreach($packages as $package)
                                    <option value="{{ $package->id }}">{{ $package->name }} ({{ number_format($package->price, 2) }} {{ __('clinics.egp') }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Spinner Loader -->
                        <div id="previewLoader" class="text-center my-4 d-none">
                            <i class="fa fa-spinner fa-spin fa-2x text-warning"></i>
                            <p class="text-muted mt-2">{{ __('clinics.analyzing_package_diff') }}</p>
                        </div>

                        <!-- Preview Container -->
                        <div id="previewContainer" class="d-none">
                            <div class="alert alert-info py-2 small">
                                <i class="fa fa-info-circle"></i> {{ __('clinics.package_invoice_warning') }}
                            </div>

                            <!-- 1. Features To Be Activated -->
                            <div class="card mb-3 border-success">
                                <div class="card-header bg-success text-white font-weight-bold py-2">
                                    <i class="fa fa-plus-circle"></i> {{ __('clinics.new_features_activation') }}
                                </div>
                                <div class="card-body py-2">
                                    <ul id="toBeActivatedList" class="mb-0 text-success font-weight-bold pl-3"></ul>
                                </div>
                            </div>

                            <!-- 2. Features Remaining Active -->
                            <div class="card mb-3 border-info">
                                <div class="card-header bg-info text-white font-weight-bold py-2">
                                    <i class="fa fa-check-circle"></i> {{ __('clinics.existing_features_retained') }}
                                </div>
                                <div class="card-body py-2">
                                    <ul id="toRemainActiveList" class="mb-0 text-info pl-3"></ul>
                                </div>
                            </div>

                            <!-- 3. Candidate Features for Disabling -->
                            <div class="card mb-3 border-danger">
                                <div class="card-header bg-danger text-white font-weight-bold py-2">
                                    <i class="fa fa-exclamation-triangle"></i> {{ __('clinics.features_candidate_for_deactivation') }}
                                </div>
                                <div class="card-body py-2">
                                    <p class="small text-muted mb-2">{{ __('clinics.addons_retained_warning') }}</p>
                                    <div id="candidatesForDisablingContainer"></div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('clinics.cancel') }}</button>
                    <button type="button" id="confirmPackageChangeBtn" class="btn btn-warning font-weight-bold" disabled>
                        <i class="fa fa-check"></i> {{ __('clinics.confirm_apply_package') }}
                    </button>
                </div>
                </div>
            </div>
        </div>
    @endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        $('.feature-toggle').on('change', function() {
            var is_enabled = $(this).prop('checked') ? 1 : 0;
            var featureId = $(this).data('feature-id');
            var url = "{{ route('admin.clinics.toggle-feature', ['clinic' => $clinic->slug, 'feature' => ':featureId']) }}".replace(':featureId', featureId);
            var switchInput = $(this);
            var badge = $('#featureBadge-' + featureId);

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    is_enabled: is_enabled
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (is_enabled) {
                            badge.removeClass('badge-secondary').addClass('badge-success').text("{{ __('features.enabled') }}");
                        } else {
                            badge.removeClass('badge-success').addClass('badge-secondary').text("{{ __('features.disabled') }}");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        switchInput.prop('checked', !is_enabled);
                    }
                },
                error: function(xhr) {
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('clinics.alert_error_change') }}");
                    }
                    switchInput.prop('checked', !is_enabled);
                }
            });
        });

        var currentClinicSlug = '';

        // Open Package Modal
        $('.open-package-modal').on('click', function() {
            currentClinicSlug = $(this).data('slug');
            var clinicName = $(this).data('name');

            $('#modalClinicSlug').val(currentClinicSlug);
            $('#modalClinicName').text(clinicName);
            $('#selectNewPackage').val('');
            $('#previewContainer').addClass('d-none');
            $('#confirmPackageChangeBtn').prop('disabled', true);

            $('#packageChangeModal').modal('show');
        });

        // Package Selection Changed -> Preview Diff via AJAX
        $('#selectNewPackage').on('change', function() {
            var packageId = $(this).val();
            if (!packageId) {
                $('#previewContainer').addClass('d-none');
                $('#confirmPackageChangeBtn').prop('disabled', true);
                return;
            }

            $('#previewLoader').removeClass('d-none');
            $('#previewContainer').addClass('d-none');

            var previewUrl = "{{ route('admin.clinics.preview-package-change', ':slug') }}".replace(':slug', currentClinicSlug);

            $.ajax({
                type: "POST",
                url: previewUrl,
                data: {
                    _token: "{{ csrf_token() }}",
                    package_id: packageId
                },
                success: function(res) {
                    $('#previewLoader').addClass('d-none');
                    if (res.success) {
                        // Render 1. To be activated
                        var activeHtml = '';
                        if (res.to_be_activated.length > 0) {
                            $.each(res.to_be_activated, function(i, feat) {
                                activeHtml += '<li>' + feat.name + ' (<code>' + feat.key + '</code>)</li>';
                            });
                        } else {
                            activeHtml = '<li class="text-muted font-weight-normal">{{ __('clinics.no_new_features_added') }}</li>';
                        }
                        $('#toBeActivatedList').html(activeHtml);

                        // Render 2. To remain active
                        var remainHtml = '';
                        if (res.to_remain_active.length > 0) {
                            $.each(res.to_remain_active, function(i, feat) {
                                remainHtml += '<li>' + feat.name + ' (<code>' + feat.key + '</code>)</li>';
                            });
                        } else {
                            remainHtml = '<li class="text-muted">{{ __('clinics.no_common_features') }}</li>';
                        }
                        $('#toRemainActiveList').html(remainHtml);

                        // Render 3. Candidates for disabling with checkboxes
                        var disableHtml = '';
                        if (res.candidates_for_disabling.length > 0) {
                            $.each(res.candidates_for_disabling, function(i, feat) {
                                disableHtml += '<div class="custom-control custom-checkbox mb-1">' +
                                    '<input type="checkbox" class="custom-control-input disable-feat-checkbox" id="disableFeat-' + feat.id + '" name="disable_feature_ids[]" value="' + feat.id + '" checked>' +
                                    '<label class="custom-control-label font-weight-bold text-danger" for="disableFeat-' + feat.id + '" style="cursor:pointer;">' +
                                        feat.name + ' (<code>' + feat.key + '</code>) - <span class="text-secondary small">{{ __('clinics.check_to_disable_addon') }}</span>' +
                                    '</label>' +
                                '</div>';
                            });
                        } else {
                            disableHtml = '<p class="text-success mb-0 font-weight-bold"><i class="fa fa-check"></i> {{ __('clinics.no_candidate_features_deactivation') }}</p>';
                        }
                        $('#candidatesForDisablingContainer').html(disableHtml);

                        $('#previewContainer').removeClass('d-none');
                        $('#confirmPackageChangeBtn').prop('disabled', false);
                    }
                },
                error: function() {
                    $('#previewLoader').addClass('d-none');
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('clinics.package_preview_error') }}");
                    }
                }
            });
        });

        // Confirm Package Change
        $('#confirmPackageChangeBtn').on('click', function() {
            var packageId = $('#selectNewPackage').val();
            if (!packageId) return;

            var disableFeatureIds = [];
            $('.disable-feat-checkbox:checked').each(function() {
                disableFeatureIds.push($(this).val());
            });

            var confirmUrl = "{{ route('admin.clinics.change-package', ':slug') }}".replace(':slug', currentClinicSlug);

            $.ajax({
                type: "POST",
                url: confirmUrl,
                data: {
                    _token: "{{ csrf_token() }}",
                    package_id: packageId,
                    disable_feature_ids: disableFeatureIds
                },
                success: function(res) {
                    if (res.success) {
                        $('#packageChangeModal').modal('hide');
                        if (typeof toastr !== "undefined") {
                            toastr.success(res.message);
                        }
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    }
                },
                error: function() {
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('clinics.package_change_error') }}");
                    }
                }
            });
        });

        $('#btn-test-paymob-connection').on('click', function() {
            var btn = $(this);
            var doctorId = $('input[name="clinic_staff_id"]').val();
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> {{ __('clinics.testing_connection') }}');

            $.ajax({
                url: "{{ route('admin.clinics.payment-gateway.test', $clinic) }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    gateway_name: 'paymob',
                    clinic_staff_id: doctorId
                },
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fa fa-bolt"></i> {{ __('clinics.test_connection') }}');
                    if (res.success) {
                        if (typeof toastr !== "undefined") toastr.success(res.message);
                    } else {
                        if (typeof toastr !== "undefined") toastr.warning(res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa fa-bolt"></i> {{ __('clinics.test_connection') }}');
                    var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : "{{ __('clinics.connection_error_paymob') }}";
                    if (typeof toastr !== "undefined") toastr.error(msg);
                }
            });
        });
    });

    function printQr() {
        var win = window.open('', '_blank');
        win.document.write('<html><head><title>' + {!! json_encode(__('clinics.print_qr_title')) !!} + {!! json_encode($clinic->name) !!} + '<\/title>');
        win.document.write('<style>body{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100vh;font-family:sans-serif;margin:0;} svg{width:350px;height:350px;} h2{margin-top:20px; text-align:center;}<\/style><\/head><body>');
        win.document.write(document.getElementById('qr-container').innerHTML);
        win.document.write('<h2>' + {!! json_encode($clinic->name) !!} + '<\/h2>');
        win.document.write('<p style="text-align:center;color:#666;">' + {!! json_encode(__('clinics.print_qr_footer')) !!} + '<\/p>');
        win.document.write('<\/body><\/html>');
        win.document.close();
        win.focus();
        setTimeout(function() {
            win.print();
            win.close();
        }, 500);
    }
</script>
@endpush

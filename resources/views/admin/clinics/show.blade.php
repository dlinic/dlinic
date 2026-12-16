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
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.clinics.index')<a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ $clinic->name }}</a></li>
        </ul>
    </div>

    <!-- Header Actions -->
    <div class="mb-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <span class="badge {{ $clinic->status === 'active' ? 'badge-success' : 'badge-danger' }} p-2" style="font-size: 14px;">
                <i class="fa fa-circle"></i> {{ $clinic->status === 'active' ? __('clinics.active') : __('clinics.suspended') }}
            </span>
            @if($clinic->isAwaitingKycActivation())
                <span class="badge badge-warning text-dark p-2" style="font-size: 13px;">
                    <i class="fa fa-id-card"></i> {{ __('دفع وبانتظار اعتماد أوراق النقابة') }}
                </span>
            @elseif($clinic->isExpiredTrial())
                <span class="badge badge-danger p-2" style="font-size: 13px;">
                    <i class="fa fa-clock-o"></i> {{ __('التجربة انتهت') }}
                </span>
            @elseif($clinic->isTrial())
                <span class="badge badge-info p-2" style="font-size: 13px;">
                    <i class="fa fa-flask"></i> {{ __('حساب تجريبي • متبقي :days يوم', ['days' => $clinic->trialDaysRemaining() ?? 0]) }}
                </span>
            @endif
        </div>
        <div>
            @if($clinic->isAwaitingKycActivation() || $clinic->isTrial())
                @adminRoute('admin.doctor-kyc.index')<a href="{{ route('admin.doctor-kyc.index', ['clinic_id' => $clinic->id]) }}" class="btn btn-warning btn-sm font-weight-bold"><i class="fa fa-id-card"></i> {{ __('مراجعة أوراق الطبيب (KYC)') }}</a>@endadminRoute
            @endif
            @adminRoute('admin.clinics.edit')<a href="{{ route('admin.clinics.edit', $clinic) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i> {{ __('clinics.edit') }}</a>@endadminRoute
            @adminRoute('admin.clinics.index')<a href="{{ route('admin.clinics.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> {{ __('clinics.cancel') }}</a>@endadminRoute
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
                    @can('admin.branches.view')<a class="nav-link" id="branches-tab" data-toggle="tab" href="#branches" role="tab"><i class="fa fa-map-marker"></i> {{ __('clinics.tab_branches') }} ({{ $branchesCount ?? $clinic->branches->count() }})</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.clinics.staff')<a class="nav-link" id="staff-tab" data-toggle="tab" href="#staff" role="tab"><i class="fa fa-users"></i> {{ __('clinics.tab_staff') }} ({{ $staffCount ?? $clinic->staff->count() }})</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.clinics.patients')<a class="nav-link" id="patients-tab" data-toggle="tab" href="#patients" role="tab"><i class="fa fa-user-plus"></i> {{ __('clinics.tab_patients') }} ({{ $patientsCount ?? $clinic->patients->count() }})</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.clinics.appointments')<a class="nav-link" id="appointments-tab" data-toggle="tab" href="#appointments" role="tab"><i class="fa fa-calendar"></i> {{ __('clinics.tab_appointments') }} ({{ $appointmentsCount ?? $clinic->appointments->count() }})</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.clinic-features.view')<a class="nav-link" id="features-tab" data-toggle="tab" href="#features" role="tab"><i class="fa fa-cubes"></i> {{ __('clinics.tab_features') }}</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.subscriptions.view')<a class="nav-link" id="subscription-tab" data-toggle="tab" href="#subscription" role="tab"><i class="fa fa-credit-card"></i> {{ __('clinics.tab_subscription') }}</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.clinic-payment-gateways.view')<a class="nav-link" id="payment-gateway-tab" data-toggle="tab" href="#payment-gateway" role="tab"><i class="fa fa-money"></i> {{ __('clinics.payment_gateway_tab') }}</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.clinic-apps.view')<a class="nav-link" id="app-tab" data-toggle="tab" href="#app" role="tab"><i class="fa fa-mobile fa-lg"></i> {{ __('clinics.tab_app') }}</a>@endcan
                </li>
                <li class="nav-item">
                    @can('admin.clinics.activity')<a class="nav-link" id="activity-tab" data-toggle="tab" href="#activity" role="tab"><i class="fa fa-history"></i> {{ __('clinics.tab_activity') }}</a>@endcan
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="clinicTabsContent">

                <!-- Tab 1: Overview -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-user-md"></i> {{ __('clinics.doctor_owner_info') }}</h5>
                            <div class="table-responsive">
                            <table class="table table-striped table-bordered mb-0" style="table-layout: fixed; width: 100%;">
                                <colgroup>
                                    <col style="width: 35%;">
                                    <col style="width: 65%;">
                                </colgroup>
                                <tr><th style="white-space: normal !important;">{{ __('clinics.doctor_name') }}:</th><td style="white-space: normal !important; word-break: break-word;"><strong>{{ $clinic->doctor_name }}</strong></td></tr>
                                <tr><th style="white-space: normal !important;">{{ __('clinics.doctor_phone') }}:</th><td style="white-space: normal !important;"><span dir="ltr" class="d-inline-block">{{ $clinic->doctor_phone }}</span></td></tr>
                                <tr><th style="white-space: normal !important;">{{ __('clinics.doctor_email') }}:</th><td style="white-space: normal !important; word-break: break-word;">{{ $clinic->doctor_email ?: '-' }}</td></tr>
                            </table>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-building"></i> {{ __('clinics.clinic_info') }}</h5>
                            <div class="table-responsive">
                            <table class="table table-striped table-bordered mb-0" style="table-layout: fixed; width: 100%;">
                                <colgroup>
                                    <col style="width: 35%;">
                                    <col style="width: 65%;">
                                </colgroup>
                                <tr><th style="white-space: normal !important;">{{ __('clinics.name') }}:</th><td style="white-space: normal !important; word-break: break-word;"><strong>{{ $clinic->name }}</strong></td></tr>
                                <tr><th style="white-space: normal !important;">{{ __('clinics.specialty') }}:</th><td style="white-space: normal !important;"><span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></td></tr>
                                <tr><th style="white-space: normal !important;">{{ __('clinics.visual_identity') }}</th>
                                    <td style="white-space: normal !important;">
                                        <span class="badge p-2 text-white mb-1" style="background-color: {{ $clinic->primary_color }};">{{ __('clinics.primary_color_label') }} ({{ $clinic->primary_color }})</span>
                                        @if($clinic->secondary_color)
                                            <span class="badge p-2 text-dark border mb-1" style="background-color: {{ $clinic->secondary_color }};">{{ __('clinics.secondary_color_label') }} ({{ $clinic->secondary_color }})</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr><th style="white-space: normal !important;">{{ __('clinics.app_type') }}:</th>
                                    <td style="white-space: normal !important; word-break: break-word;">
                                        <span class="badge {{ $clinic->app_type === 'workspace' ? 'badge-secondary' : 'badge-primary' }}">
                                            {{ $clinic->app_type === 'workspace' ? __('clinics.workspace') : __('clinics.white_label') }}
                                        </span>
                                        @if($clinic->app_type === 'workspace' && $clinic->workspace_qr_token)
                                            @php
                                                $qrToken = (string) $clinic->workspace_qr_token;
                                                $maskedQrToken = mb_strlen($qrToken) > 8
                                                    ? mb_substr($qrToken, 0, 8) . '••••••••'
                                                    : str_repeat('•', max(4, mb_strlen($qrToken)));
                                            @endphp
                                            <div class="mt-2 small text-muted d-flex align-items-center" style="flex-wrap: wrap !important; gap: 6px;">
                                                <span><i class="fa fa-qrcode"></i> {{ __('clinics.qr_token') }}</span>
                                                <code class="mb-0" dir="ltr">{{ $maskedQrToken }}</code>
                                                <input type="hidden" id="workspace-qr-token-copy" value="{{ $clinic->workspace_qr_token }}">
                                                <button class="btn btn-sm btn-outline-primary py-0 px-2" style="margin: 0 !important;" type="button" data-on-click="dlCopyText(this, '#workspace-qr-token-copy', @js(app()->getLocale() === 'ar' ? 'تم نسخ توكن الـ QR بنجاح' : 'QR token copied successfully'))">
                                                    <i class="fa fa-copy"></i> {{ __('clinics.copy_btn') }}
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                @if($clinic->hasFeature('clinic-web-dashboard'))
                                    @php
                                        $portalDomain = config('tenancy.web_portal_domain', 'localhost');
                                        $portalScheme = request()->getScheme();
                                        $portalPort = request()->getPort();
                                        $portSuffix = ($portalPort && ! in_array((int) $portalPort, [80, 443], true)) ? ':' . $portalPort : '';
                                        $clinicPortalUrl = $portalScheme . '://' . $clinic->slug . '.' . $portalDomain . $portSuffix . '/login';
                                    @endphp
                                    <tr>
                                        <th style="white-space: normal !important;">{{ app()->getLocale() === 'ar' ? 'لوحة تحكم العيادة للويب' : 'Clinic Web Dashboard' }}:</th>
                                        <td style="white-space: normal !important;">
                                            <div class="input-group input-group-sm" style="width: 100%; min-width: 0; max-width: 100%;">
                                                <input type="text" id="clinic-web-portal-url" class="form-control form-control-sm text-left font-mono" style="min-width: 0; width: 1%; flex: 1 1 auto;" readonly value="{{ $clinicPortalUrl }}" dir="ltr">
                                                <div class="input-group-append" style="flex-shrink: 0;">
                                                    <button class="btn btn-sm btn-outline-primary" style="margin: 0 !important;" type="button" data-on-click="dlCopyText(this, '#clinic-web-portal-url', @js(app()->getLocale() === 'ar' ? 'تم نسخ رابط لوحة العيادة' : 'Clinic dashboard URL copied'))">
                                                        <i class="fa fa-copy"></i> {{ __('clinics.copy_btn') }}
                                                    </button>
                                                    <a href="{{ $clinicPortalUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary" style="margin: 0 !important;" title="{{ app()->getLocale() === 'ar' ? 'فتح لوحة العيادة' : 'Open Clinic Dashboard' }}">
                                                        <i class="fa fa-external-link"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                <tr><th style="white-space: normal !important;">{{ __('clinics.created_at') }}:</th><td style="white-space: normal !important;">{{ $clinic->created_at ? $clinic->created_at->format('Y-m-d H:i') : '-' }}</td></tr>
                            </table>
                            </div>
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
                @can('admin.branches.view')<div class="tab-pane fade" id="branches" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-primary mb-0"><i class="fa fa-map-marker"></i> {{ __('clinics.branches_list') }}</h5>
                        @adminRoute('admin.branches.create')<a href="{{ route('admin.branches.create', ['clinic_id' => $clinic->id, 'redirect_to_clinic' => 1]) }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> {{ __('branches.create_new') }}
                        </a>@endadminRoute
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
                                @php
                                    $branchList = $branches ?? $clinic->branches;
                                @endphp
                                @forelse($branchList as $branch)
                                <tr>
                                    <td>{{ $branchList instanceof \Illuminate\Pagination\AbstractPaginator ? $loop->iteration + ($branchList->currentPage() - 1) * $branchList->perPage() : $loop->iteration }}</td>
                                    <td><strong>{{ $branch->name }}</strong></td>
                                    <td><span dir="ltr" class="d-inline-block">{{ $branch->phone ?: '-' }}</span></td>
                                    <td>{{ $branch->address ?: '-' }}</td>
                                    <td>
                                        <span class="badge {{ $branch->status === 'active' ? 'badge-success' : 'badge-danger' }}">
                                            {{ $branch->status === 'active' ? __('branches.active') : __('branches.inactive') }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($branch->google_maps_url)
                                            <a href="{{ $branch->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-map-pin"></i> {{ __('clinics.btn_map') }}
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @adminRoute('admin.branches.show')<a href="{{ route('admin.branches.show', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]) }}" class="btn btn-sm btn-info" title="{{ __('clinics.show') }}"><i class="fa fa-eye"></i></a>@endadminRoute
                                        @adminRoute('admin.branches.edit')<a href="{{ route('admin.branches.edit', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]) }}" class="btn btn-sm btn-dark" title="{{ __('clinics.edit') }}"><i class="fa fa-edit"></i></a>@endadminRoute
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted p-4">{{ __('clinics.no_branches') }}</td></tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="7" />
                        </table>
                    </div>
                    @if(($branches ?? null) instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $branches->fragment('branches')->links() }}
                        </div>
                    @endif
                </div>@endcan

                <!-- Tab 3: Staff -->
                @can('admin.clinics.staff')<div class="tab-pane fade" id="staff" role="tabpanel">
                    @include('admin.clinics.partials.doctor_credentials_alert')
                    <h5 class="text-primary mb-3"><i class="fa fa-users"></i> {{ __('clinics.staff_list') }}</h5>
                    <div class="table-responsive">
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
                                <th>{{ __('clinics.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $staffList = $staffMembers ?? $clinic->staff;
                            @endphp
                            @forelse($staffList as $member)
                            <tr>
                                <td>{{ $staffList instanceof \Illuminate\Pagination\AbstractPaginator ? $loop->iteration + ($staffList->currentPage() - 1) * $staffList->perPage() : $loop->iteration }}</td>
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
                                <td>
                                    @if($member->staff_type === 'doctor')
                                        @adminRoute('admin.clinics.reset-doctor-password')<form method="POST" action="{{ route('admin.clinics.reset-doctor-password', $clinic) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('clinics.confirm_reset_doctor_password'))) }});">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                                <i class="fa fa-key"></i> {{ __('clinics.reset_doctor_password_btn') }}
                                            </button>
                                        </form>@endadminRoute
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center text-muted">{{ __('clinics.no_staff') }}</td></tr>
                            @endforelse
                        </tbody>
                        <x-admin.table-skeleton :rows="6" :cols="8" />
                    </table>
                    </div>
                    @if(($staffMembers ?? null) instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $staffMembers->fragment('staff')->links() }}
                        </div>
                    @endif
                </div>@endcan

                <!-- Tab 4: Patients -->
                @can('admin.clinics.patients')<div class="tab-pane fade" id="patients" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-user-plus"></i> {{ __('clinics.patients_list') }}</h5>
                    <div class="table-responsive">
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
                            @php
                                $patientList = $patients ?? $clinic->patients;
                            @endphp
                            @forelse($patientList as $patient)
                            <tr>
                                <td>{{ $patientList instanceof \Illuminate\Pagination\AbstractPaginator ? $loop->iteration + ($patientList->currentPage() - 1) * $patientList->perPage() : $loop->iteration }}</td>
                                <td><strong>{{ $patient->name }}</strong></td>
                                <td>{{ $patient->phone }}</td>
                                <td>{{ $patient->gender === 'male' ? __('clinics.gender_male') : __('clinics.gender_female') }}</td>
                                <td>{{ $patient->created_at ? $patient->created_at->format('Y-m-d') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">{{ __('clinics.no_patients') }}</td></tr>
                            @endforelse
                        </tbody>
                        <x-admin.table-skeleton :rows="6" :cols="5" />
                    </table>
                    </div>
                    @if(($patients ?? null) instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $patients->fragment('patients')->links() }}
                        </div>
                    @endif
                </div>@endcan

                <!-- Tab 5: Appointments -->
                @can('admin.clinics.appointments')<div class="tab-pane fade" id="appointments" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-calendar"></i> {{ __('clinics.appointments_history') }}</h5>
                    <div class="table-responsive">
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
                            @php
                                $appointmentList = $appointments ?? $clinic->appointments;
                            @endphp
                            @forelse($appointmentList as $appointment)
                            <tr>
                                <td>{{ $appointmentList instanceof \Illuminate\Pagination\AbstractPaginator ? $loop->iteration + ($appointmentList->currentPage() - 1) * $appointmentList->perPage() : $loop->iteration }}</td>
                                <td><strong>{{ $appointment->patient ? $appointment->patient->name : '-' }}</strong></td>
                                <td>{{ $appointment->appointment_date }}</td>
                                <td>{{ $appointment->start_time }}</td>
                                <td><span class="badge badge-light border">{{ $appointment->consultation_type ?? '-' }}</span></td>
                                <td><span class="badge badge-info">{{ $appointment->status }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted">{{ __('clinics.no_appointments') }}</td></tr>
                            @endforelse
                        </tbody>
                        <x-admin.table-skeleton :rows="6" :cols="6" />
                    </table>
                    </div>
                    @if(($appointments ?? null) instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $appointments->fragment('appointments')->links() }}
                        </div>
                    @endif
                </div>@endcan

                <!-- Tab 6: Features -->
                @can('admin.clinic-features.view')<div class="tab-pane fade" id="features" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-cubes"></i> {{ __('clinics.manage_feature_flags') }}</h5>
                    <p class="text-muted">{{ __('clinics.feature_flags_desc') }}</p>
                    <div class="table-responsive">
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
                                        @adminRoute('admin.clinics.toggle-feature')<input type="checkbox" class="custom-control-input feature-toggle"
                                               id="featureSwitch-{{ $feature->id }}"
                                               data-feature-id="{{ $feature->id }}"
                                    data-feature-key="{{ $feature->key }}"
                                               {{ $isEnabled ? 'checked' : '' }}>@endadminRoute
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
                </div>@endcan

                <!-- Tab 7: Subscription & Billing -->
                @can('admin.subscriptions.view')<div class="tab-pane fade" id="subscription" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-primary mb-0"><i class="fa fa-credit-card"></i> {{ __('clinics.subscriptions_and_invoices') }}</h5>
                        <div class="d-flex flex-wrap gap-2">
                        @adminRoute('admin.subscriptions.refund')
                            @if(($refundableSubscription ?? null) && ! empty($refundableSubscription->paymob_transaction_id))
                                <button type="button" class="btn btn-outline-danger btn-sm" data-toggle="modal" data-target="#refundLastSubscriptionModal">
                                    <i class="fa fa-undo"></i> {{ __('clinics.refund_last_subscription') }}
                                </button>
                            @elseif($refundableSubscription ?? null)
                                <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="{{ __('clinics.refund_cash_hint') }}">
                                    <i class="fa fa-undo"></i> {{ __('clinics.refund_last_subscription') }}
                                </button>
                            @endif
                        @endadminRoute
                        @adminRoute('admin.clinics.change-package')<button type="button" class="btn btn-warning btn-sm open-package-modal" data-slug="{{ $clinic->slug }}" data-name="{{ $clinic->name }}">
                            <i class="fa fa-cubes"></i> {{ __('clinics.btn_package') }}
                        </button>@endadminRoute
                        </div>
                    </div>
                    @if(($refundableSubscription ?? null) && empty($refundableSubscription->paymob_transaction_id))
                        <div class="alert alert-light border small mb-3"><i class="fa fa-info-circle"></i> {{ __('clinics.refund_cash_hint') }}</div>
                    @endif
                    <div class="table-responsive">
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
                            @php
                                $billingList = $billings ?? $clinic->billings;
                            @endphp
                            @forelse($billingList as $billing)
                            <tr>
                                <td>{{ $billingList instanceof \Illuminate\Pagination\AbstractPaginator ? $loop->iteration + ($billingList->currentPage() - 1) * $billingList->perPage() : $loop->iteration }}</td>
                                <td>
                                    @if($billing->isAddon())
                                        <span class="badge badge-warning">{{ $billing->feature ? $billing->feature->name : __('subscriptions.addon_feature') }}</span>
                                    @else
                                        <strong>{{ $billing->package ? $billing->package->name : '-' }}</strong>
                                    @endif
                                </td>
                                <td>{{ number_format(($billing->net_amount > 0 ? $billing->net_amount : $billing->amount), 2) }} {{ __('clinics.egp') }}</td>
                                <td>
                                    @if($billing->isAddon())
                                        <span class="badge badge-warning">{{ __('subscriptions.one_time') }}</span>
                                    @else
                                        <span class="badge badge-info">{{ $billing->billing_cycle === 'yearly' ? __('packages.yearly') : __('packages.monthly') }}</span>
                                    @endif
                                </td>
                                <td>{{ $billing->starts_at ? $billing->starts_at->format('Y-m-d') : '-' }}</td>
                                <td>{{ $billing->ends_at ? $billing->ends_at->format('Y-m-d') : ($billing->isAddon() ? __('subscriptions.permanent') : '-') }}</td>
                                <td><span class="badge badge-success">{{ $billing->payment_status }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted">{{ __('clinics.no_subscriptions') }}</td></tr>
                            @endforelse
                        </tbody>
                        <x-admin.table-skeleton :rows="6" :cols="7" />
                    </table>
                    </div>
                    @if(($billings ?? null) instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $billings->fragment('subscription')->links() }}
                        </div>
                    @endif

                    {{-- Every refund made for this clinic: through the gateway or marked by hand. --}}
                    <h5 class="text-primary mt-4 mb-3"><i class="fa fa-undo"></i> {{ __('clinics.refund_history') }}</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('clinics.refund_date') }}</th>
                                    <th>{{ __('clinics.refund_invoice') }}</th>
                                    <th>{{ __('clinics.amount') }}</th>
                                    <th>{{ __('clinics.refund_reason') }}</th>
                                    <th>{{ __('clinics.refund_how') }}</th>
                                    <th>{{ __('clinics.refund_by') }}</th>
                                    <th>{{ __('clinics.refund_result') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($refundHistory ?? collect()) as $refund)
                                    <tr>
                                        <td><small>{{ $refund['at'] ? $refund['at']->format('Y-m-d H:i') : '-' }}</small></td>
                                        <td>#{{ $refund['billing_id'] }}</td>
                                        <td>{{ number_format($refund['amount'], 2) }} {{ __('clinics.egp') }}</td>
                                        <td><small>{{ $refund['reason'] !== '' ? $refund['reason'] : '-' }}</small></td>
                                        <td>{{ $refund['via'] === 'gateway' ? __('clinics.refund_via_gateway') : __('clinics.refund_via_manual') }}</td>
                                        <td>{{ $refund['by_id'] ? ($refundAdmins[$refund['by_id']] ?? '#'.$refund['by_id']) : '-' }}</td>
                                        <td>
                                            @if($refund['status'] === 'succeeded')
                                                <span class="badge badge-success">{{ __('clinics.refund_status_succeeded') }}</span>
                                            @elseif($refund['status'] === 'failed')
                                                <span class="badge badge-danger" title="{{ $refund['error'] }}">{{ __('clinics.refund_status_failed') }}</span>
                                            @else
                                                <span class="badge badge-warning">{{ __('clinics.refund_status_pending') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted">{{ __('clinics.refund_history_empty') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if(($refundableSubscription ?? null) && ! empty($refundableSubscription->paymob_transaction_id))
                        @adminRoute('admin.subscriptions.refund')
                        @php
                            $refundTotal = (float) ($refundableSubscription->net_amount > 0 ? $refundableSubscription->net_amount : $refundableSubscription->amount);
                            $refundLeft = max(0, $refundTotal - (float) ($refundableSubscription->refunded_amount ?? 0));
                        @endphp
                        <div class="modal fade" id="refundLastSubscriptionModal" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <form class="modal-content" method="POST" action="{{ route('admin.subscriptions.refund', ['subscription' => $refundableSubscription->id, 'clinic_id' => $clinic->id]) }}" data-submit-once>
                                    @csrf
                                    <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                                    <input type="hidden" name="return_to" value="clinic">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="fa fa-undo"></i> {{ __('clinics.refund_last_subscription') }}</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('clinics.close') }}"><span aria-hidden="true">&times;</span></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="alert alert-warning small">{{ __('clinics.refund_modal_warning') }}</div>
                                        <p class="mb-2">
                                            #{{ $refundableSubscription->id }} -
                                            <strong>{{ $refundableSubscription->package?->name ?? '-' }}</strong>
                                            ({{ $refundableSubscription->starts_at?->format('Y-m-d') ?? '-' }} / {{ $refundableSubscription->ends_at?->format('Y-m-d') ?? '-' }})
                                        </p>
                                        <p class="mb-3">{{ __('clinics.refund_left') }}: <strong>{{ number_format($refundLeft, 2) }} {{ __('clinics.egp') }}</strong></p>
                                        <div class="form-group">
                                            <label for="refund_amount">{{ __('clinics.refund_amount_label') }}</label>
                                            <input type="number" step="0.01" min="0.01" max="{{ $refundLeft }}" name="refund_amount" id="refund_amount" class="form-control" placeholder="{{ number_format($refundLeft, 2, '.', '') }}">
                                            <small class="form-text text-muted">{{ __('clinics.refund_amount_hint') }}</small>
                                        </div>
                                        <div class="form-group">
                                            <label for="refund_reason">{{ __('clinics.refund_reason') }} <span class="text-danger">*</span></label>
                                            <textarea name="refund_reason" id="refund_reason" class="form-control" rows="3" maxlength="500" required></textarea>
                                        </div>
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="refund_confirm" required>
                                            <label class="custom-control-label" for="refund_confirm">{{ __('clinics.refund_confirm') }}</label>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('clinics.close') }}</button>
                                        <button type="submit" class="btn btn-danger"><i class="fa fa-undo"></i> {{ __('clinics.refund_submit') }}</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        @endadminRoute
                    @endif
                </div>@endcan

                <!-- Tab 8: Application -->
                @can('admin.clinic-apps.view')<div class="tab-pane fade" id="app" role="tabpanel">
                    @if($clinic->app_type === 'workspace')
                        <h5 class="text-primary mb-3"><i class="fa fa-qrcode fa-lg"></i> {{ __('clinics.workspace_qr_token') }}</h5>

                        @if($clinic->status === 'active')
                            <div class="row mb-4">
                                <div class="col-md-4 text-center">
                                    <div class="p-3 bg-white border rounded d-inline-block shadow-sm" id="qr-container">
                                        {!! $workspaceQrSvg ?? '' !!}
                                        <div class="mt-2 pt-2 border-top text-center">
                                            <small class="text-muted d-block" style="font-size: 11px;">{{ __('clinics.workspace_short_code') }}</small>
                                            <h4 class="font-weight-bold text-primary mb-0" style="letter-spacing: 2px; font-size: 20px;">{{ $clinic->workspace_short_code }}</h4>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-primary btn-sm px-3" data-on-click="printQr()">
                                            <i class="fa fa-print"></i> {{ __('clinics.print_qr_code') }}
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="alert alert-info">
                                        <h5><i class="fa fa-info-circle"></i> {{ __('clinics.guide_title') }}</h5>
                                        <ul class="mb-0 pr-3 mt-2" style="list-style-type: arabic-indic;">
                                            <li>{{ __('clinics.guide_step_1') }}</li>
                                            <li>{!! __('clinics.guide_step_2', ['code' => e($clinic->workspace_short_code)]) !!}</li>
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
                                            @adminRoute('admin.clinics.regenerate-qr-token')<form action="{{ route('admin.clinics.regenerate-qr-token', $clinic) }}" method="POST" data-on-submit="return confirm({{ Js::from((string) (__('clinics.regenerate_qr_confirm'))) }});">
                                                @csrf
                                                <button type="submit" class="btn btn-warning font-weight-bold btn-sm">
                                                    <i class="fa fa-refresh"></i> {{ __('clinics.regenerate_qr_submit') }}
                                                </button>
                                            </form>@endadminRoute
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
                                            @adminRoute('admin.clinics.update-short-code')<form action="{{ route('admin.clinics.update-short-code', $clinic) }}" method="POST">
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
                                            </form>@endadminRoute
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
                                <div class="table-responsive">
                                <table class="table table-bordered">
                                    <tr><th>{{ __('clinics.app_name') }}</th><td><strong>{{ $clinic->app->app_name }}</strong></td></tr>
                                    <tr><th>{{ __('clinics.build_status') }}</th><td><span class="badge badge-warning">{{ $clinic->app->status }}</span></td></tr>
                                    <tr><th>{{ __('clinics.android_package') }}</th><td><code>{{ $clinic->app->android_package_name ?: __('clinics.under_prep') }}</code></td></tr>
                                    <tr><th>iOS Bundle ID:</th><td><code>{{ $clinic->app->ios_bundle_id ?: __('clinics.under_prep') }}</code></td></tr>
                                </table>
                                </div>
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
                                        <div class="alert alert-info mb-0">
                                            <strong><i class="fa fa-lock"></i> {{ __('clinics.white_label') }}:</strong>
                                            {{ __('clinics.whitelabel_upgraded_notice') }}
                                            @if($clinic->database_name)
                                                (<code>{{ $clinic->database_name }}</code>)
                                            @endif
                                            {{ __('clinics.whitelabel_no_downgrade_notice') }}
                                        </div>
                                    @else
                                        <div class="alert alert-warning">
                                            <strong><i class="fa fa-info-circle"></i> {{ __('clinics.warning_convert_whitelabel_title') }}</strong>
                                            {{ __('clinics.warning_convert_whitelabel') }}
                                            <br>
                                            <small class="text-danger font-weight-bold d-block mt-1">
                                                {{ __('clinics.whitelabel_oneway_warning') }}
                                            </small>
                                        </div>

                                        @adminRoute('admin.clinics.change-app-type')<form action="{{ route('admin.clinics.change-app-type', $clinic) }}" method="POST" class="mt-3">
                                            @csrf
                                            <div class="custom-control custom-checkbox mb-3">
                                                <input type="checkbox" class="custom-control-input" id="confirmAppTypeChange" name="confirm_app_type_change" value="1" required>
                                                <label class="custom-control-label text-danger font-weight-bold" for="confirmAppTypeChange" style="cursor: pointer;">
                                                    {{ __('clinics.acknowledge_sensitive') }}
                                                </label>
                                            </div>
                                            <button type="submit" class="btn btn-danger font-weight-bold">
                                                <i class="fa fa-exchange"></i> {{ __('clinics.btn_convert_app_type') }} {{ __('clinics.white_label') }}
                                            </button>
                                        </form>@endadminRoute
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>@endcan

                <!-- Tab 9: Activity Log -->
                @can('admin.clinics.activity')<div class="tab-pane fade" id="activity" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-history"></i> {{ __('clinics.sensitive_actions') }}</h5>
                    <div class="table-responsive">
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
                            @php
                                $activityList = $activityLogs ?? $clinic->activityLogs;
                            @endphp
                            @forelse($activityList as $log)
                            <tr>
                                <td>{{ $activityList instanceof \Illuminate\Pagination\AbstractPaginator ? $loop->iteration + ($activityList->currentPage() - 1) * $activityList->perPage() : $loop->iteration }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->description }}</td>
                                <td>{{ $log->causer ? $log->causer->name : __('clinics.system') }}</td>
                                <td>{{ $log->created_at ? $log->created_at->format('Y-m-d H:i') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">{{ __('clinics.no_activities') }}</td></tr>
                            @endforelse
                        </tbody>
                        <x-admin.table-skeleton :rows="6" :cols="5" />
                    </table>
                    </div>
                    @if(($activityLogs ?? null) instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $activityLogs->fragment('activity')->links() }}
                        </div>
                    @endif
                </div>@endcan

                <!-- Tab: Paymob account per doctor -->
                @can('admin.clinic-payment-gateways.view')<div class="tab-pane fade" id="payment-gateway" role="tabpanel">
                    @php
                        $hasOnlinePaymentFeature = (bool) ($hasOnlinePaymentFeature ?? false);
                        $doctorsList = $doctorsList ?? collect();
                        $selectedDoctorId = $selectedDoctorId ?? null;
                        $paymobGateway = $paymobGateway ?? null;
                        $paymobExtra = $paymobGateway?->extra_settings ?? [];
                        $paymobMode = (string) ($paymobExtra['mode'] ?? 'sandbox_test');
                        $isProductionLiveMode = $paymobMode === 'production_live';
                        $paymobCallbackUrls = collect([
                            'card' => [
                                'label' => 'Card',
                                'integration_id' => $isProductionLiveMode
                                    ? ($paymobGateway?->integration_id_card)
                                    : ($paymobExtra['sandbox_integration_id_card'] ?? null),
                            ],
                            'wallet' => [
                                'label' => 'Wallet',
                                'integration_id' => $isProductionLiveMode
                                    ? ($paymobGateway?->integration_id_wallet)
                                    : ($paymobExtra['sandbox_integration_id_wallet'] ?? null),
                            ],
                            'cash' => [
                                'label' => 'Cash',
                                'integration_id' => $isProductionLiveMode
                                    ? ($paymobExtra['production_integration_id_cash'] ?? null)
                                    : ($paymobExtra['sandbox_integration_id_cash'] ?? null),
                            ],
                        ])->map(function (array $channel) use ($clinic) {
                            $integrationId = $channel['integration_id'];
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
                                            <i class="fa fa-credit-card"></i> {{ __('clinics.paymob_tab_title') }}
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content" id="gatewayPillsContent">
                                    {{-- Legacy Moyasar UI is intentionally not rendered; this product uses Paymob only. --}}
                                    {{-- <!-- 1. MOYASAR TAB -->
                                    <div class="tab-pane fade d-none" id="pill-moyasar" role="tabpanel">
                                        <div class="tile shadow-sm border p-4">
                                            @adminRoute('admin.clinics.payment-gateway.update')<form method="POST" action="{{ route('admin.clinics.payment-gateway.update', $clinic) }}">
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
                                            </form>@endadminRoute
                                        </div>
                                    </div>

                                    --}}
                                    <!-- 2. PAYMOB TAB -->
                                    <div class="tab-pane fade show active" id="pill-paymob" role="tabpanel">
                                        <div class="tile shadow-sm border p-4">
                                            @adminRoute('admin.clinics.payment-gateway.update')<form method="POST" action="{{ route('admin.clinics.payment-gateway.update', $clinic) }}">
                                                @csrf
                                                <input type="hidden" name="gateway_name" value="paymob">
                                                <input type="hidden" name="clinic_staff_id" value="{{ $selectedDoctorId }}">

                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="paymob_doctor_selector">{{ __('clinics.doctor_account_label') }}</label>
                                                    <select id="paymob_doctor_selector" class="form-control" data-on-change="dlGoWithValue(this, @js(route('admin.clinics.show', $clinic).'?doctor_id='), '#payment-gateway')">
                                                        @foreach($doctorsList as $doc)
                                                            <option value="{{ $doc->id }}" @selected((int) $selectedDoctorId === (int) $doc->id)>{{ $doc->name }} ({{ $doc->specialty ?: __('clinics.doctor_default_title') }})</option>
                                                        @endforeach
                                                    </select>
                                                    <small class="form-text text-muted">{{ __('clinics.paymob_doctor_isolation_hint') }}</small>
                                                </div>

                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="paymob_mode">{{ __('clinics.paymob_mode_label') }}</label>
                                                    <select name="mode" id="paymob_mode" class="form-control" required>
                                                        <option value="">{{ __('clinics.paymob_mode_select') }}</option>
                                                        <option value="sandbox_test" @selected(($paymobExtra['mode'] ?? '') === 'sandbox_test')>{{ __('clinics.paymob_mode_sandbox') }}</option>
                                                        @if(app()->isProduction())
                                                            <option value="production_live" @selected(($paymobExtra['mode'] ?? '') === 'production_live')>{{ __('clinics.paymob_mode_production') }}</option>
                                                        @endif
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
                                                        <small class="form-text text-muted">{{ __('clinics.paymob_toggle_hint') }}</small>
                                                    </div>
                                                </div>

                                                @php
                                                    $paymobVerifiedMethods = is_array($paymobExtra['verified_methods'] ?? null) ? $paymobExtra['verified_methods'] : [];
                                                @endphp
                                                <div class="alert {{ $paymobGateway?->test_verified_at ? 'alert-success' : 'alert-secondary' }} py-2 small">
                                                    @if($paymobGateway?->test_verified_at)
                                                        <i class="fa fa-check-circle"></i>
                                                        {{ __('clinics.paymob_last_verified', ['time' => $paymobGateway->test_verified_at->diffForHumans()]) }}
                                                        @if($paymobVerifiedMethods !== [])
                                                            — {{ __('clinics.paymob_verified_channels') }}: <span dir="ltr">{{ implode(', ', $paymobVerifiedMethods) }}</span>
                                                        @endif
                                                    @else
                                                        <i class="fa fa-info-circle"></i> {{ __('clinics.paymob_not_verified_yet') }}
                                                    @endif
                                                    <div class="mt-1 text-muted">{{ __('clinics.paymob_activation_steps') }}</div>
                                                </div>

                                                <div class="alert alert-info py-2">
                                                    {{ app()->isProduction() ? __('clinics.paymob_prod_keys_notice') : __('clinics.paymob_nonprod_keys_notice') }}
                                                </div>

                                                <details id="paymob_sandbox_details" class="border rounded p-3 mb-3" @if(($paymobExtra['mode'] ?? 'sandbox_test') === 'sandbox_test') open @endif>
                                                    <summary class="font-weight-bold">{{ __('clinics.paymob_sandbox_details') }}</summary>
                                                    <div class="row mt-3">
                                                         <div class="col-md-6 form-group">
                                                             <label>Sandbox API Key</label>
                                                             <input type="password" name="sandbox_api_key" class="form-control" autocomplete="new-password" placeholder="{{ __('clinics.saved_key_placeholder') }}">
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
                                                             <input type="password" name="sandbox_hmac_secret" class="form-control" autocomplete="new-password" placeholder="{{ __('clinics.saved_secret_placeholder') }}">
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
                                                            <small class="form-text text-muted">{{ __('clinics.paymob_cash_test_hint') }}</small>
                                                        </div>
                                                    </div>
                                                </details>

                                                @if(app()->isProduction())
                                                <details id="paymob_production_details" class="border rounded p-3 mb-3" @if(($paymobExtra['mode'] ?? '') === 'production_live') open @endif>
                                                    <summary class="font-weight-bold text-danger">{{ __('clinics.paymob_production_details') }}</summary>
                                                    <div class="row mt-3">
                                                        <div class="col-md-6 form-group">
                                                            <label>Live API Key</label>
                                                            <input type="password" name="api_key" class="form-control" autocomplete="new-password" placeholder="{{ __('clinics.saved_key_placeholder') }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>Live HMAC Secret</label>
                                                            <input type="password" name="hmac_secret" class="form-control" autocomplete="new-password" placeholder="{{ __('clinics.saved_secret_placeholder') }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>Live Card Integration ID</label>
                                                            <input type="text" name="integration_id_card" class="form-control" value="{{ $paymobGateway?->integration_id_card ?? '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>Live Wallet Integration ID</label>
                                                            <input type="text" name="integration_id_wallet" class="form-control" value="{{ $paymobGateway?->integration_id_wallet ?? '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>Live Cash Integration ID</label>
                                                            <input type="text" name="production_integration_id_cash" class="form-control" value="{{ $paymobExtra['production_integration_id_cash'] ?? '' }}">
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>Live iFrame ID</label>
                                                            <input type="text" name="iframe_id" class="form-control" value="{{ $paymobGateway?->iframe_id ?? '' }}">
                                                        </div>
                                                    </div>
                                                </details>
                                                @endif

                                                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                                    @adminRoute('admin.clinics.payment-gateway.test')<button type="button" id="btn-test-paymob-connection" class="btn btn-outline-info">
                                                        <i class="fa fa-bolt"></i> {{ __('clinics.test_connection') }}
                                                    </button>@endadminRoute
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fa fa-save"></i> {{ __('clinics.save_gateway_settings') }}
                                                    </button>
                                                </div>
                                            </form>@endadminRoute
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="tile bg-light border shadow-sm p-4">
                                    <h6 class="font-weight-bold text-dark mb-3"><i class="fa fa-info-circle text-primary"></i> {{ __('clinics.paymob_links_per_integration') }}</h6>

                                    @forelse($paymobCallbackUrls as $callback)
                                        <div class="border rounded p-2 mb-3">
                                            <strong>{{ $callback['label'] }} — {{ __('clinics.paymob_integration_prefix') }} {{ $callback['integration_id'] }}</strong>
                                            <label class="small font-weight-bold text-muted mt-2">Integration Processed Callback URL (POST)</label>
                                            <div class="input-group mb-2">
                                                <input type="text" class="form-control form-control-sm text-left font-mono" readonly value="{{ $callback['processed_url'] }}" dir="ltr">
                                                <div class="input-group-append">
                                                    <button class="btn btn-sm btn-secondary" type="button" data-on-click="dlCopyText(this, 'input', @js(__('clinics.webhook_copied')))">
                                                        <i class="fa fa-copy"></i> {{ __('clinics.copy_btn') }}
                                                    </button>
                                                </div>
                                            </div>
                                            <label class="small font-weight-bold text-muted">Integration Response Callback URL (GET)</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control form-control-sm text-left font-mono" readonly value="{{ $callback['response_url'] }}" dir="ltr">
                                                <div class="input-group-append">
                                                    <button class="btn btn-sm btn-secondary" type="button" data-on-click="dlCopyText(this, 'input', @js(__('clinics.webhook_copied')))">
                                                        <i class="fa fa-copy"></i> {{ __('clinics.copy_btn') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="alert alert-warning py-2 small">{{ __('clinics.paymob_save_sandbox_first') }}</div>
                                    @endforelse

                                    <div class="alert alert-info py-2 small mb-0">
                                        <i class="fa fa-lightbulb-o"></i> <strong>{{ __('clinics.important_notes') }}</strong>
                                        <ul class="mb-0 pr-3 mt-1">
                                            <li>{{ __('clinics.note_cash_always_available') }}</li>
                                            <li>{{ __('clinics.paymob_note_callback_https') }}</li>
                                            <li>{{ __('clinics.paymob_note_https_required') }}</li>
                                            <li>{{ __('clinics.paymob_note_per_doctor') }}</li>
                                            <li>{{ __('clinics.paymob_note_no_sharing') }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>@endcan

            </div>
        </div>
    </div>

@adminRoute('admin.clinics.change-package')@include('admin.clinics.partials.package_change_modal')@endadminRoute
    @endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        // Only accept a plain tab id from the URL fragment (no selector / HTML injection into jQuery).
        var rawHash = window.location.hash || '';
        if (/^#[A-Za-z][\w-]{0,63}$/.test(rawHash)) {
            var hashTab = $('#clinicTabs a').filter(function () {
                return $(this).attr('href') === rawHash;
            });
            if (hashTab.length) {
                hashTab.first().tab('show');
            }
        }

        $('.feature-toggle').on('change', function() {
            var is_enabled = $(this).prop('checked') ? 1 : 0;
            var featureId = $(this).data('feature-id');
            var url = "{{ route('admin.clinics.toggle-feature', ['clinic' => $clinic->slug, 'feature' => ':featureId']) }}".replace(':featureId', encodeURIComponent($(this).data('feature-key')));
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

        $('#paymob_mode').on('change', function() {
            var mode = $(this).val();
            if (mode === 'production_live') {
                $('#paymob_sandbox_details').prop('open', false);
                $('#paymob_production_details').prop('open', true);
            } else if (mode === 'sandbox_test') {
                $('#paymob_production_details').prop('open', false);
                $('#paymob_sandbox_details').prop('open', true);
            }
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
                        // Refresh so the verified status and channels shown above are current.
                        // Stay on this doctor's Paymob tab after the refresh.
                        setTimeout(function () {
                            var target = new URL("{{ route('admin.clinics.show', $clinic) }}", window.location.href);
                            target.searchParams.set('doctor_id', doctorId);
                            target.hash = 'payment-gateway';
                            if (target.pathname + target.search === window.location.pathname + window.location.search) {
                                window.location.hash = 'payment-gateway';
                                window.location.reload();
                            } else {
                                window.location.assign(target.toString());
                            }
                        }, 2500);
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
        var qrContainer = document.getElementById('qr-container');
        if (!qrContainer) return;

        var win = window.open('', '_blank');
        if (!win) return;

        var doc = win.document;
        var qrTitle = @json(__('clinics.print_qr_title'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        var clinicName = @json($clinic->name, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        var qrFooter = @json(__('clinics.print_qr_footer'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        doc.title = qrTitle + clinicName;

        var style = doc.createElement('style');
        style.textContent = 'body{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100vh;font-family:sans-serif;margin:0;} svg{width:350px;height:350px;} h2{margin-top:20px; text-align:center;}';
        doc.head.appendChild(style);

        while (doc.body.firstChild) {
            doc.body.removeChild(doc.body.firstChild);
        }
        Array.prototype.forEach.call(qrContainer.childNodes, function(node) {
            doc.body.appendChild(doc.importNode(node, true));
        });

        var heading = doc.createElement('h2');
        heading.textContent = clinicName;
        doc.body.appendChild(heading);

        var footer = doc.createElement('p');
        footer.style.textAlign = 'center';
        footer.style.color = '#666';
        footer.textContent = qrFooter;
        doc.body.appendChild(footer);

        win.focus();
        setTimeout(function() {
            win.print();
            win.close();
        }, 500);
    }
</script>
@endpush

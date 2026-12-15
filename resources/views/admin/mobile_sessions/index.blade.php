@extends('layouts.admin.app')

@section('title', __('admin.mobile_sessions.title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-shield"></i> {{ __('admin.mobile_sessions.header') }}</h1>
            <p>{{ __('admin.mobile_sessions.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.mobile_sessions.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.mobile_sessions.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Metrics Row -->
    <div class="row mb-4" data-admin-kpi-grid>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="widget-small primary coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-tablet fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.mobile_sessions.total_active') }}</h4>
                    <p><b>{{ number_format($totalTokens) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="widget-small info coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-users fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.mobile_sessions.patient_sessions') }}</h4>
                    <p><b>{{ number_format($patientTokensCount) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-4">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-user-md fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.mobile_sessions.staff_sessions') }}</h4>
                    <p><b>{{ number_format($staffTokensCount) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.mobile-sessions.index')<form method="GET" action="{{ route('admin.mobile-sessions.index') }}">
                <div class="row">
                    <div class="col-md-5 form-group mb-md-0">
                        <label>{{ __('admin.mobile_sessions.token_type_label') }}</label>
                        <select name="token_name" class="form-control form-control-sm">
                            <option value="">{{ __('admin.mobile_sessions.all_apps') }}</option>
                            <option value="patient-app" {{ request('token_name') === 'patient-app' ? 'selected' : '' }}>{{ __('admin.mobile_sessions.patient_app_option') }}</option>
                            <option value="staff-app" {{ request('token_name') === 'staff-app' ? 'selected' : '' }}>{{ __('admin.mobile_sessions.staff_app_option') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group mb-md-0">
                        <label>{{ __('admin.mobile_sessions.user_category_label') }}</label>
                        <select name="tokenable_type" class="form-control form-control-sm">
                            <option value="">{{ __('admin.mobile_sessions.all_users') }}</option>
                            <option value="patient" {{ request('tokenable_type') === 'patient' ? 'selected' : '' }}>{{ __('admin.mobile_sessions.patients_only') }}</option>
                            <option value="staff" {{ request('tokenable_type') === 'staff' ? 'selected' : '' }}>{{ __('admin.mobile_sessions.staff_only') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-0 d-flex align-items-end" style="gap: 6px;">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> {{ __('admin.mobile_sessions.filter_btn') }}</button>
                        @adminRoute('admin.mobile-sessions.index')<a href="{{ route('admin.mobile-sessions.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> {{ __('admin.mobile_sessions.reset_btn') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Sessions Table -->
    <div class="tile">
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th># ID</th>
                            <th>{{ __('admin.mobile_sessions.col_user') }}</th>
                            <th>{{ __('admin.mobile_sessions.col_category') }}</th>
                            <th>{{ __('admin.mobile_sessions.col_clinic') }}</th>
                            <th>{{ __('admin.mobile_sessions.col_session_name') }}</th>
                            <th>{{ __('admin.mobile_sessions.col_abilities') }}</th>
                            <th>{{ __('admin.mobile_sessions.col_last_used') }}</th>
                            <th>{{ __('admin.mobile_sessions.col_login_at') }}</th>
                            <th>{{ __('admin.mobile_sessions.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tokens as $token)
                            <tr>
                                <td><code>#{{ $token->id }}</code></td>
                                <td>
                                    @if($token->user)
                                        <strong>{{ $token->user->name }}</strong>
                                        <div class="small text-muted" dir="ltr">{{ $token->user->phone }}</div>
                                    @else
                                        <span class="text-muted">{{ __('admin.mobile_sessions.unknown_user', ['id' => $token->tokenable_id]) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if(str_contains($token->tokenable_type, 'Patient'))
                                        <span class="badge badge-info"><i class="fa fa-user"></i> {{ __('admin.mobile_sessions.badge_patient') }}</span>
                                    @else
                                        <span class="badge badge-warning text-dark"><i class="fa fa-user-md"></i> {{ __('admin.mobile_sessions.badge_staff') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($token->user && $token->user->clinic)
                                        <span class="badge badge-light border">{{ $token->user->clinic->name }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td><code>{{ $token->name }}</code></td>
                                <td>
                                    <small class="text-muted">
                                        {{ $token->abilities ?: '["*"]' }}
                                    </small>
                                </td>
                                <td>
                                    @if($token->last_used_at)
                                        <span class="badge badge-success">
                                            <i class="fa fa-clock-o"></i> {{ \Carbon\Carbon::parse($token->last_used_at)->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="text-muted small">{{ __('admin.mobile_sessions.not_recorded_yet') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <small>{{ \Carbon\Carbon::parse($token->created_at)->format('Y-m-d H:i') }}</small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @if($token->user && $token->clinic_id)
                                        @adminRoute('admin.mobile-sessions.destroy')<form method="POST" action="{{ route('admin.mobile-sessions.destroy', ['id' => $token->id, 'clinic_id' => $token->clinic_id]) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('admin.mobile_sessions.revoke_confirm'))) }});">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="clinic_id" value="{{ $token->clinic_id }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('admin.mobile_sessions.revoke_tooltip') }}">
                                                <i class="fa fa-sign-out"></i> {{ __('admin.mobile_sessions.revoke_btn') }}
                                            </button>
                                        </form>@endadminRoute

                                            @adminRoute('admin.mobile-sessions.revoke-all')<form method="POST" action="{{ route('admin.mobile-sessions.revoke-all') }}" class="d-inline ml-1" data-on-submit="return confirm({{ Js::from((string) (__('admin.mobile_sessions.revoke_all_confirm'))) }});">
                                                @csrf
                                                <input type="hidden" name="tokenable_type" value="{{ $token->tokenable_type }}">
                                                <input type="hidden" name="tokenable_id" value="{{ $token->tokenable_id }}">
                                                <input type="hidden" name="clinic_id" value="{{ $token->clinic_id }}">
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin.mobile_sessions.revoke_all_tooltip') }}">
                                                    <i class="fa fa-lock"></i> {{ __('admin.mobile_sessions.revoke_all_btn') }}
                                                </button>
                                            </form>@endadminRoute
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">{{ __('admin.mobile_sessions.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <x-admin.table-skeleton :rows="6" :cols="9" />
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $tokens->links() }}
            </div>
        </div>
    </div>
@endsection

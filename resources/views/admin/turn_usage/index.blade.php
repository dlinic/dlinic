@extends('layouts.admin.app')

@section('title', __('admin.turn_usage.title'))

@section('content')
    @php
        $gb = fn ($v) => number_format((float) $v, $v >= 100 ? 0 : ($v >= 1 ? 2 : 3));
        $usd = fn ($v) => '$'.number_format((float) $v, 2);
        $barClass = $free_used_percent >= 90 ? 'bg-danger' : ($free_used_percent >= 70 ? 'bg-warning' : 'bg-success');
        $maxDay = collect($days)->max('egress_gb') ?: 1;
    @endphp

    <div class="app-title">
        <div>
            <h1><i class="fa fa-video-camera"></i> {{ __('admin.turn_usage.header') }}</h1>
            <p>{{ __('admin.turn_usage.subtitle') }}</p>
        </div>
        <form method="GET" action="{{ route('admin.turn-usage.index') }}" class="form-inline">
            <label class="mr-2 ml-2" for="turn-month">{{ __('admin.turn_usage.month') }}</label>
            <select id="turn-month" name="month" class="form-control form-control-sm" data-on-change="this.form.submit()">
                @foreach ($months as $m)
                    <option value="{{ $m }}" @selected($m === $month)>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $m)->translatedFormat('F Y') }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if (! $configured)
        <div class="tile" id="turn-usage-not-configured">
            <h3 class="tile-title"><i class="fa fa-plug"></i> {{ __('admin.turn_usage.not_configured_title') }}</h3>
            <p>{{ __('admin.turn_usage.not_configured_body') }}</p>
            <pre dir="ltr" class="bg-light p-2 mb-0">CLOUDFLARE_ACCOUNT_ID=...
CLOUDFLARE_ANALYTICS_API_TOKEN=...</pre>
        </div>
    @elseif ($error)
        <div class="alert alert-danger" id="turn-usage-error">
            <i class="fa fa-exclamation-triangle"></i> {{ __('admin.turn_usage.error', ['error' => $error]) }}
        </div>
    @else
        <div class="row mb-4" data-admin-kpi-grid>
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="widget-small primary coloured-icon" data-admin-kpi-real>
                    <i class="icon fa fa-cloud-download fa-3x"></i>
                    <div class="info">
                        <h4>{{ __('admin.turn_usage.used') }}</h4>
                        <p><b dir="ltr">{{ $gb($egress_gb) }} GB</b></p>
                    </div>
                </div>
                <x-admin.kpi-skeleton-card variant="widget" />
            </div>
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="widget-small {{ $free_used_percent >= 90 ? 'danger' : 'success' }} coloured-icon" data-admin-kpi-real>
                    <i class="icon fa fa-gift fa-3x"></i>
                    <div class="info">
                        <h4>{{ __('admin.turn_usage.free_left') }}</h4>
                        <p><b dir="ltr">{{ $gb(max(0, $free_gb - $egress_gb)) }} / {{ $gb($free_gb) }} GB</b></p>
                    </div>
                </div>
                <x-admin.kpi-skeleton-card variant="widget" />
            </div>
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                    <i class="icon fa fa-usd fa-3x"></i>
                    <div class="info">
                        <h4>{{ __('admin.turn_usage.estimated_cost') }}</h4>
                        <p><b dir="ltr">{{ $usd($estimated_cost) }}</b></p>
                    </div>
                </div>
                <x-admin.kpi-skeleton-card variant="widget" />
            </div>
            <div class="col-md-3">
                <div class="widget-small info coloured-icon" data-admin-kpi-real>
                    <i class="icon fa fa-user-md fa-3x"></i>
                    <div class="info">
                        <h4>{{ __('admin.turn_usage.doctors_count') }}</h4>
                        <p><b>{{ collect($doctors)->whereNotNull('clinic_id')->count() }}</b></p>
                    </div>
                </div>
                <x-admin.kpi-skeleton-card variant="widget" />
            </div>
        </div>

        <div class="tile">
            <h3 class="tile-title">{{ __('admin.turn_usage.free_allowance') }}</h3>
            <div class="progress" style="height: 22px;">
                <div class="progress-bar {{ $barClass }}" role="progressbar" style="width: {{ max(1, $free_used_percent) }}%;"
                     aria-valuenow="{{ $free_used_percent }}" aria-valuemin="0" aria-valuemax="100">{{ $free_used_percent }}%</div>
            </div>
            <p class="text-muted small mt-2 mb-0">
                {{ __('admin.turn_usage.allowance_note', ['free' => $gb($free_gb), 'price' => $usd($price_per_gb)]) }}
                @if ($billable_gb > 0)
                    <strong class="text-danger">{{ __('admin.turn_usage.over_by', ['gb' => $gb($billable_gb)]) }}</strong>
                @endif
            </p>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="tile">
                    <h3 class="tile-title">{{ __('admin.turn_usage.per_doctor') }}</h3>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered table-sm" id="turn-usage-doctors">
                            <thead class="thead-light">
                                <tr>
                                    <th>{{ __('admin.turn_usage.col_doctor') }}</th>
                                    <th>{{ __('admin.turn_usage.col_clinic') }}</th>
                                    <th>{{ __('admin.turn_usage.col_used') }}</th>
                                    <th>{{ __('admin.turn_usage.col_share') }}</th>
                                    <th>{{ __('admin.turn_usage.col_cost') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($doctors as $row)
                                    <tr>
                                        <td>{{ $row['clinic_id'] ? ($row['doctor_name'] ?: __('admin.turn_usage.unknown_doctor')) : __('admin.turn_usage.untagged') }}</td>
                                        <td>
                                            @if ($row['clinic_id'])
                                                {{ $row['clinic_name'] ?: '#'.$row['clinic_id'] }}
                                            @else
                                                <small class="text-muted">{{ __('admin.turn_usage.untagged_note') }}</small>
                                            @endif
                                        </td>
                                        <td dir="ltr" class="text-right">{{ $gb($row['egress_gb']) }} GB</td>
                                        <td>
                                            <div class="progress" style="height: 14px; min-width: 80px;">
                                                <div class="progress-bar" style="width: {{ max(1, $row['share_percent']) }}%;">{{ $row['share_percent'] }}%</div>
                                            </div>
                                        </td>
                                        <td dir="ltr" class="text-right">{{ $usd($row['estimated_cost']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">{{ __('admin.turn_usage.no_usage') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small mb-0">{{ __('admin.turn_usage.per_doctor_note') }}</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tile">
                    <h3 class="tile-title">{{ __('admin.turn_usage.per_day') }}</h3>
                    @forelse ($days as $day)
                        <div class="d-flex align-items-center mb-1 small">
                            <span class="text-muted" style="width: 70px;" dir="ltr">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m') }}</span>
                            <div class="progress flex-grow-1 mx-2" style="height: 10px;">
                                <div class="progress-bar" style="width: {{ max(1, $day['egress_gb'] / $maxDay * 100) }}%;"></div>
                            </div>
                            <span dir="ltr" style="width: 80px;" class="text-right">{{ $gb($day['egress_gb']) }} GB</span>
                        </div>
                    @empty
                        <p class="text-muted text-center mb-0">{{ __('admin.turn_usage.no_usage') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
        <p class="text-muted small">{{ __('admin.turn_usage.refresh_note') }}</p>
    @endif
@endsection

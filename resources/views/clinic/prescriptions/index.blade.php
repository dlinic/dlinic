@extends('layouts.clinic.app')

@section('title', __('الروشتات الإلكترونية'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-file-medical"></i> {{ __('أرشيف الروشتات الإلكترونية') }}</h1>
        <p>{{ __('إجمالي:') }} <strong>{{ (int) ($data['summary']['total'] ?? 0) }}</strong></p>
    </div>
    @if(\App\Support\DoctorAdminAccess::canOpenWeb('prescriptions.create'))
        <a href="{{ route('clinic.prescriptions.create') }}" class="btn btn-sm btn-clinic-primary">
            <i class="fa fa-plus"></i> {{ __('إصدار روشتة جديدة') }}
        </a>
    @endif
</div>

<div class="tile mb-3">
    <form method="GET" action="{{ route('clinic.prescriptions') }}" class="form-row">
        <div class="col-md-9 mb-2">
            <input type="text" name="search" class="form-control" value="{{ $data['search'] ?? '' }}" placeholder="{{ __('بحث باسم المريض أو عنوان الروشتة...') }}">
        </div>
        <div class="col-md-3 mb-2">
            <button type="submit" class="btn btn-clinic-primary btn-block"><i class="fa fa-search"></i> {{ __('بحث') }}</button>
        </div>
    </form>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>{{ __('الكود') }}</th>
                    <th>{{ __('العنوان / التشخيص') }}</th>
                    <th>{{ __('المريض') }}</th>
                    <th>{{ __('الطبيب') }}</th>
                    <th>{{ __('التاريخ') }}</th>
                    <th>{{ __('الملف') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['prescriptions'] ?? []) as $rx)
                    <tr>
                        <td><code>{{ $rx['code'] ?? ('#'.$rx['id']) }}</code></td>
                        <td>
                            <strong>{{ $rx['title'] }}</strong>
                            @if(!empty($rx['notes']))<div class="small text-muted">{{ \Illuminate\Support\Str::limit($rx['notes'], 80) }}</div>@endif
                        </td>
                        <td>
                            <strong>{{ $rx['patient_name'] ?? '-' }}</strong>
                            <div class="small text-muted" dir="ltr">{{ $rx['patient_phone'] ?? '' }}</div>
                        </td>
                        <td>{{ $rx['doctor_name'] ?? '-' }}</td>
                        <td>{{ $rx['date'] ?? '-' }}</td>
                        <td>
                            @if(!empty($rx['file_url']))
                                <a href="{{ $rx['file_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                    <i class="fa fa-print"></i> {{ __('عرض / طباعة') }}
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا توجد روشتات مسجلة.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

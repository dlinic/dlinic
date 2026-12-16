@extends('layouts.clinic.app')

@section('title', __('التوجيهات الغذائية والرعاية'))

@section('content')
@php $patient = $data['patient'] ?? []; @endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-heartbeat"></i> {{ __('توجيهات الرعاية والنظام الغذائي:') }} {{ $patient['name'] ?? '-' }}</h1>
    </div>
    <a href="{{ route('clinic.patients.emr', $patient['id']) }}" class="btn btn-sm btn-outline-secondary">{{ __('العودة للملف الطبي') }}</a>
</div>

<div class="row">
    @if(\App\Support\DoctorAdminAccess::canWriteDietInstructions($currentStaff ?? null))
        <div class="col-lg-5 mb-4">
            <div class="tile">
                <h4 class="tile-title">{{ __('إضافة توجيه جديد') }}</h4>
                <form action="{{ route('clinic.patients.diet-instructions.store', $patient['id']) }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>{{ __('التصنيف') }} *</label>
                        <input type="text" name="category" class="form-control" placeholder="{{ __('تغذية / رعاية / أدوية...') }}" required>
                    </div>
                    <div class="form-group">
                        <label>{{ __('العنوان') }} *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>{{ __('الملخص والتفاصيل') }}</label>
                        <textarea name="summary" class="form-control" rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label>{{ __('اللون المميز') }}</label>
                        <select name="color" class="form-control">
                            <option value="emerald">Emerald</option>
                            <option value="blue">Blue</option>
                            <option value="purple">Purple</option>
                            <option value="amber">Amber</option>
                            <option value="rose">Rose</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-clinic-primary btn-block">{{ __('حفظ التوجيه') }}</button>
                </form>
            </div>
        </div>
    @endif

    <div class="{{ \App\Support\DoctorAdminAccess::canWriteDietInstructions($currentStaff ?? null) ? 'col-lg-7' : 'col-lg-12' }} mb-4">
        <div class="tile">
            <h4 class="tile-title">{{ __('التوجيهات المسجلة') }}</h4>
            @forelse(($data['instructions'] ?? []) as $ins)
                <div class="border rounded p-3 mb-3 d-flex justify-content-between align-items-start">
                    <div>
                        <span class="badge badge-info mb-1">{{ $ins['category'] ?? '-' }}</span>
                        <h6 class="font-weight-bold mb-1">{{ $ins['title'] ?? '-' }}</h6>
                        <p class="text-muted small mb-0">{{ $ins['summary'] ?? '' }}</p>
                    </div>
                    @if(\App\Support\DoctorAdminAccess::canWriteDietInstructions($currentStaff ?? null))
                        <form action="{{ route('clinic.patients.diet-instructions.destroy', ['id' => $patient['id'], 'instructionId' => $ins['id']]) }}" method="POST" class="delete-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-muted text-center py-4 mb-0">{{ __('لا توجد توجيهات مسجلة لهذا المريض.') }}</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

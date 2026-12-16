@extends('layouts.clinic.app')

@section('title', __('الشهادات والمؤهلات'))

@section('content')
@php $doc = $data['doctor'] ?? []; @endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-graduation-cap"></i> {{ __('المؤهلات العلمية والشهادات والجوائز') }}</h1>
    </div>
</div>

<div class="tile mb-4">
    <h4 class="tile-title">{{ __('البيانات المهنية للطبيب') }}</h4>
    <form action="{{ route('clinic.doctor-certificates.credentials') }}" method="POST">
        @csrf
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>{{ __('المسمى الوظيفي (عربي)') }}</label>
                <input type="text" name="title" class="form-control" value="{{ old('title', $doc['title'] ?? '') }}">
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('التخصص') }}</label>
                <input type="text" name="specialty" class="form-control" value="{{ old('specialty', $doc['specialty'] ?? '') }}">
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('سنوات الخبرة') }}</label>
                <input type="number" name="experience_years" class="form-control" min="0" max="80" value="{{ old('experience_years', $doc['experience_years'] ?? 0) }}">
            </div>
        </div>
        <div class="form-group">
            <label>{{ __('النبذة المهنية') }}</label>
            <textarea name="bio" class="form-control" rows="3">{{ old('bio', $doc['bio'] ?? '') }}</textarea>
        </div>
        <div class="form-group">
            <label>{{ __('العضويات والزمالات') }}</label>
            <textarea name="memberships" class="form-control" rows="2">{{ old('memberships', $doc['memberships'] ?? '') }}</textarea>
        </div>
        <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-save"></i> {{ __('حفظ البيانات المهنية') }}</button>
    </form>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="tile h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="tile-title mb-0">{{ __('الشهادات الأكاديمية') }}</h4>
                <button type="button" class="btn btn-xs btn-clinic-primary" data-toggle="modal" data-target="#addCertModal"><i class="fa fa-plus"></i> {{ __('إضافة') }}</button>
            </div>
            <ul class="list-group">
                @forelse(($data['certificates'] ?? []) as $cert)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $cert['name'] }}</strong>
                            <small class="d-block text-muted">{{ $cert['institution'] ?? '' }} — {{ $cert['year'] ?? '' }}</small>
                        </div>
                        <form action="{{ route('clinic.doctor-certificates.destroy', $cert['id']) }}" method="POST" class="delete-form m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fa fa-trash"></i></button>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('لا توجد شهادات مسجلة.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="tile h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="tile-title mb-0">{{ __('الجوائز والتكريمات') }}</h4>
                <button type="button" class="btn btn-xs btn-clinic-primary" data-toggle="modal" data-target="#addAwardModal"><i class="fa fa-plus"></i> {{ __('إضافة') }}</button>
            </div>
            <ul class="list-group">
                @forelse(($data['awards'] ?? []) as $award)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $award['title'] }}</strong>
                            <small class="d-block text-muted">{{ $award['organization'] ?? '' }} — {{ $award['year'] ?? '' }}</small>
                        </div>
                        <form action="{{ route('clinic.doctor-awards.destroy', $award['id']) }}" method="POST" class="delete-form m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fa fa-trash"></i></button>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('لا توجد جوائز مسجلة.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

{{-- Add Certificate Modal --}}
<div class="modal fade" id="addCertModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('clinic.doctor-certificates.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">{{ __('إضافة شهادة أكاديمية') }}</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <div class="form-group"><label>{{ __('اسم الشهادة') }} *</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label>{{ __('الجهة المانحة') }} *</label><input type="text" name="institution" class="form-control" required></div>
                <div class="form-group"><label>{{ __('السنة') }} *</label><input type="number" name="year" class="form-control" min="1950" max="{{ date('Y') + 5 }}" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button><button type="submit" class="btn btn-clinic-primary">{{ __('حفظ') }}</button></div>
        </form>
    </div>
</div>

{{-- Add Award Modal --}}
<div class="modal fade" id="addAwardModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('clinic.doctor-awards.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">{{ __('إضافة جائزة أو تكريم') }}</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <div class="form-group"><label>{{ __('عنوان الجائزة') }} *</label><input type="text" name="title" class="form-control" required></div>
                <div class="form-group"><label>{{ __('الجهة') }} *</label><input type="text" name="organization" class="form-control" required></div>
                <div class="form-group"><label>{{ __('السنة') }} *</label><input type="number" name="year" class="form-control" min="1950" max="{{ date('Y') + 5 }}" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button><button type="submit" class="btn btn-clinic-primary">{{ __('حفظ') }}</button></div>
        </form>
    </div>
</div>
@endsection

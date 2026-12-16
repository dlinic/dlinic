@extends('layouts.clinic.app')

@section('title', __('الإشعارات الجماعية'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-bullhorn"></i> {{ __('إرسال إشعارات جماعية (Broadcast)') }}</h1>
    </div>
</div>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="tile">
            <h4 class="tile-title">{{ __('رسالة إشعار جديدة') }}</h4>
            <form action="{{ route('clinic.broadcast.send') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>{{ __('عنوان الإشعار') }} *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>{{ __('الفئة المستهدفة') }}</label>
                    <select name="target_audience" class="form-control">
                        <option value="patients">{{ __('جميع المرضى') }} ({{ (int) ($data['patients_count'] ?? 0) }})</option>
                        <option value="all">{{ __('الكل (المرضى والطاقم)') }}</option>
                        <option value="secretary">{{ __('السكرتارية') }}</option>
                        <option value="nurse">{{ __('التمريض') }}</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>{{ __('نص الرسالة') }} *</label>
                    <textarea name="description" class="form-control" rows="4" required></textarea>
                </div>
                <button type="submit" class="btn btn-clinic-primary btn-block"><i class="fa fa-paper-plane"></i> {{ __('إرسال الآن') }}</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7 mb-4">
        <div class="tile">
            <h4 class="tile-title">{{ __('سجل الإشعارات المرسلة') }}</h4>
            @forelse(($data['recent_broadcasts'] ?? []) as $item)
                <div class="border-bottom py-2">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $item['title'] ?? '-' }}</strong>
                        <small class="text-muted">{{ $item['date'] ?? '' }}</small>
                    </div>
                    <p class="text-muted small mb-1">{{ $item['description'] ?? '' }}</p>
                    <span class="badge badge-info">{{ $item['delivery_label'] ?? $item['sent_to'] }}</span>
                </div>
            @empty
                <p class="text-muted text-center py-4 mb-0">{{ __('لا توجد إشعارات مرسلة مسبقاً.') }}</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

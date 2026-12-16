@extends('layouts.clinic.app')

@section('title', __('بنك الأسئلة الطبية'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-question-circle"></i> {{ __('إدارة الأسئلة الشائعة واستفسارات المرضى') }}</h1>
        <p>{{ __('غير مجاب:') }} <strong>{{ (int) ($data['unanswered_count'] ?? 0) }}</strong> — {{ __('منشور:') }} <strong>{{ (int) ($data['published_count'] ?? 0) }}</strong></p>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#addQaModal">
        <i class="fa fa-plus"></i> {{ __('إضافة سؤال وإجابة') }}
    </button>
</div>

<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="tile mb-4">
            <h4 class="tile-title">{{ __('أسئلة بانتظار الرد') }}</h4>
            @forelse(($data['pending_questions'] ?? []) as $q)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <strong>{{ $q['patient_name'] ?? $q['mother_name'] ?? __('مريض') }}</strong>
                        <small class="text-muted">{{ $q['time'] ?? '' }}</small>
                    </div>
                    <p class="font-weight-bold text-primary mb-2">{{ $q['question'] }}</p>
                    <form action="{{ route('clinic.qa.reply', $q['id']) }}" method="POST" class="mb-2">
                        @csrf
                        <div class="form-group mb-2">
                            <textarea name="answer" class="form-control form-control-sm" rows="2" placeholder="{{ __('اكتب إجابة الطبيب...') }}" required>{{ $q['suggested_answer'] ?? '' }}</textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-success"><i class="fa fa-reply"></i> {{ __('إرسال ونشر') }}</button>
                        </div>
                    </form>
                    <form action="{{ route('clinic.qa.reject', $q['id']) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-xs btn-outline-danger">{{ __('رفض') }}</button>
                    </form>
                </div>
            @empty
                <p class="text-muted text-center py-3 mb-0">{{ __('لا توجد أسئلة معلقة.') }}</p>
            @endforelse
        </div>

        <div class="tile">
            <h4 class="tile-title">{{ __('الأسئلة المنشورة والأرشيف') }}</h4>
            @forelse(($data['published_faqs'] ?? []) as $faq)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong>{{ $faq['question'] }}</strong>
                        <span class="badge {{ !empty($faq['is_published']) ? 'badge-success' : 'badge-secondary' }}">
                            {{ !empty($faq['is_published']) ? __('منشور') : __('مخفي') }}
                        </span>
                    </div>
                    <p class="text-muted small mb-2">{{ $faq['answer'] ?? '' }}</p>
                    <div class="d-flex gap-2">
                        <form action="{{ route('clinic.qa.toggle-publish', $faq['id']) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-outline-primary">{{ !empty($faq['is_published']) ? __('إخفاء') : __('نشر') }}</button>
                        </form>
                        <form action="{{ route('clinic.qa.delete', $faq['id']) }}" method="POST" class="delete-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger">{{ __('حذف') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-muted text-center py-3 mb-0">{{ __('لا توجد أسئلة منشورة بعد.') }}</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-4 mb-4">
        <div class="tile">
            <h4 class="tile-title">{{ __('تصنيفات الأسئلة') }}</h4>
            <form action="{{ route('clinic.qa-categories.store') }}" method="POST" class="mb-3">
                @csrf
                <div class="input-group input-group-sm">
                    <input type="text" name="name" class="form-control" placeholder="{{ __('اسم التصنيف الجديد...') }}" required>
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-clinic-primary">{{ __('إضافة') }}</button>
                    </div>
                </div>
            </form>
            <ul class="list-group">
                @forelse(($data['category_list'] ?? []) as $cat)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $cat['name'] }} <small class="text-muted">({{ (int) ($cat['questions_count'] ?? 0) }})</small></span>
                        <form action="{{ route('clinic.qa-categories.delete', $cat['id']) }}" method="POST" class="delete-form m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fa fa-trash"></i></button>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('لا توجد تصنيفات.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="modal fade" id="addQaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('clinic.qa.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إضافة سؤال شائع جديد') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('السؤال') }} *</label>
                    <input type="text" name="question" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>{{ __('الإجابة') }} *</label>
                    <textarea name="answer" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ ونشر') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

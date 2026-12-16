@extends('layouts.clinic.app')

@section('title', __('الستوريز اليومية'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-bolt"></i> {{ __('الستوريز اليومية (24 ساعة)') }}</h1>
        <p>{{ __('النشطة:') }} <strong>{{ (int) ($data['stories_count'] ?? 0) }}</strong> — {{ __('المشاهدات:') }} <strong>{{ (int) ($data['total_views'] ?? 0) }}</strong></p>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#uploadStoryModal">
        <i class="fa fa-plus"></i> {{ __('نشر ستوري جديدة') }}
    </button>
</div>

<div class="tile">
    <div class="row">
        @forelse(($data['stories'] ?? []) as $story)
            <div class="col-md-4 mb-3">
                <div class="card border h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold">{{ $story['title'] ?? __('قصة يومية') }}</h6>
                        <p class="small text-muted mb-2">
                            <i class="fa fa-eye"></i> {{ (int) ($story['views_count'] ?? 0) }}
                            &nbsp;|&nbsp;
                            <i class="fa fa-heart text-danger"></i> {{ (int) ($story['likes_count'] ?? 0) }}
                        </p>
                        <form action="{{ route('clinic.stories.delete', $story['id']) }}" method="POST" class="delete-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger btn-block"><i class="fa fa-trash"></i> {{ __('حذف') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center text-muted py-5">{{ __('لا توجد ستوريز منشورة حالياً.') }}</div>
        @endforelse
    </div>
</div>

<div class="modal fade" id="uploadStoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('clinic.stories.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('نشر ستوري يومية (صورة أو فيديو)') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('العنوان (اختياري)') }}</label>
                    <input type="text" name="title" class="form-control">
                </div>
                <div class="form-group">
                    <label>{{ __('ملف الصورة أو الفيديو') }} *</label>
                    <input type="file" name="video" class="form-control-file" accept="image/*,video/*" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('نشر الستوري') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

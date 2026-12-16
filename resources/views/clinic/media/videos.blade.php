@extends('layouts.clinic.app')

@section('title', __('فيديوهات العيادة'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-video-camera"></i> {{ __('فيديوهات العيادة التوعوية') }}</h1>
        <p>{{ __('الحد المسموح:') }} {{ (int) ($data['recent_count'] ?? 0) }} / {{ (int) ($data['max_allowed'] ?? 10) }}</p>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#uploadVideoModal">
        <i class="fa fa-upload"></i> {{ __('رفع فيديو جديد') }}
    </button>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('العنوان') }}</th>
                    <th>{{ __('التصنيف') }}</th>
                    <th>{{ __('المشاهدات / الإعجابات') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['active_videos'] ?? []) as $video)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $video['title'] ?? __('فيديو توعوي') }}</strong>
                            @if(!empty($video['description']))<div class="small text-muted">{{ \Illuminate\Support\Str::limit($video['description'], 80) }}</div>@endif
                        </td>
                        <td>{{ $video['category_name'] ?? '-' }}</td>
                        <td>
                            <span class="badge badge-info">{{ (int) ($video['views_count'] ?? 0) }} {{ __('مشاهدة') }}</span>
                            <button type="button" class="btn btn-xs btn-outline-danger ml-1 btn-likers" data-url="{{ route('clinic.media-likers', ['type' => 'video', 'id' => $video['id']]) }}">
                                <i class="fa fa-heart"></i> {{ (int) ($video['likes_count'] ?? 0) }}
                            </button>
                        </td>
                        <td>
                            <form action="{{ route('clinic.videos-upload.delete', $video['id']) }}" method="POST" class="delete-form d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i> {{ __('حذف') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('لا توجد فيديوهات مرفوعة بعد.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Upload Video Modal --}}
<div class="modal fade" id="uploadVideoModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="uploadVideoForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('رفع فيديو توعوي جديد') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('عنوان الفيديو') }}</label>
                    <input type="text" name="title" class="form-control" maxlength="255">
                </div>
                <div class="form-group">
                    <label>{{ __('التصنيف') }}</label>
                    <select name="video_category_id" class="form-control">
                        <option value="">{{ __('بدون تصنيف') }}</option>
                        @foreach(($data['categories'] ?? []) as $cat)
                            <option value="{{ $cat['id'] ?? $cat->id }}">{{ $cat['name'] ?? $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>{{ __('الوصف') }}</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>{{ __('ملف الفيديو (MP4 / MOV / WebM - حد أقصى 50MB)') }} *</label>
                    <input type="file" name="video" class="form-control-file" accept="video/*" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('رفع الفيديو') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Likers Modal --}}
<div class="modal fade" id="likersModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">{{ __('المعجبون') }}</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body" id="likersBody"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    $('#uploadVideoForm').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        $.ajax({
            url: @json(route('clinic.videos-upload.store')),
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) { toastr.success(res.message || @json(__('تم رفع الفيديو'))); setTimeout(function () { location.reload(); }, 500); },
            error: function (xhr) { toastr.error(xhr.responseJSON?.message || @json(__('فشل رفع الفيديو'))); }
        });
    });

    $('.btn-likers').on('click', function () {
        $.getJSON($(this).data('url')).done(function (res) {
            var rows = res.data || [];
            $('#likersBody').html(rows.length ? rows.map(function (r) {
                return '<div class="d-flex justify-content-between py-1 border-bottom"><strong>' + $('<div>').text(r.name).html() + '</strong><small class="text-muted">' + $('<div>').text(r.when || '').html() + '</small></div>';
            }).join('') : '<p class="text-muted text-center mb-0">' + @json(__('لا توجد إعجابات بعد.')) + '</p>');
            $('#likersModal').modal('show');
        });
    });
});
</script>
@endpush

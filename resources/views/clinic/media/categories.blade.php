@extends('layouts.clinic.app')

@section('title', __('تصنيفات الفيديوهات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-tags"></i> {{ __('تصنيفات الفيديوهات التوعوية') }}</h1>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#addVideoCatModal">
        <i class="fa fa-plus"></i> {{ __('إضافة تصنيف') }}
    </button>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('الاسم (عربي)') }}</th>
                    <th>{{ __('الاسم (إنجليزي)') }}</th>
                    <th>{{ __('عدد الفيديوهات') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['categories'] ?? []) as $cat)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $cat['name'] }}</strong></td>
                        <td>{{ $cat['name_en'] ?? '-' }}</td>
                        <td><span class="badge badge-info">{{ (int) ($cat['videos_count'] ?? 0) }}</span></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete-vcat" data-id="{{ $cat['id'] }}">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('لا توجد تصنيفات فيديو بعد.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addVideoCatModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="addVideoCatForm">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إضافة تصنيف فيديو جديد') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('الاسم بالعربية') }} *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>{{ __('الاسم بالإنجليزية') }}</label>
                    <input type="text" name="name_en" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    var apiHeaders = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Clinic-ID': String(window.Laravel.clinicId || ''),
        'Authorization': 'Bearer ' + (window.Laravel.apiToken || '')
    };

    $('#addVideoCatForm').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        fetch('/api/v1/clinic-video-categories', {
            method: 'POST',
            headers: apiHeaders,
            body: JSON.stringify({ name: fd.get('name'), name_en: fd.get('name_en') })
        }).then(function (r) { return r.json(); })
          .then(function (res) {
              if (res.success) { toastr.success(res.message || @json(__('تم الحفظ'))); location.reload(); }
              else toastr.error(res.message || @json(__('تعذر الحفظ')));
          });
    });

    $('.btn-delete-vcat').on('click', function () {
        if (!confirm(@json(__('هل تريد حذف هذا التصنيف؟')))) return;
        fetch('/api/v1/clinic-video-categories/' + encodeURIComponent($(this).data('id')), {
            method: 'DELETE',
            headers: apiHeaders
        }).then(function (r) { return r.json(); })
          .then(function (res) {
              if (res.success) { toastr.success(res.message || @json(__('تم الحذف'))); location.reload(); }
              else toastr.error(res.message || @json(__('تعذر الحذف')));
          });
    });
});
</script>
@endpush

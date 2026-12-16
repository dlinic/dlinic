@extends('layouts.clinic.app')

@section('title', __('التحاليل والأشعة الواردة'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-flask"></i> {{ __('تقارير التحاليل والأشعة الواردة من المرضى') }}</h1>
    </div>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('المريض') }}</th>
                    <th>{{ __('عنوان التقرير') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('التاريخ') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $report->patient?->name ?? '-' }}</strong>
                            <div class="small text-muted" dir="ltr">{{ $report->patient?->phone ?? '' }}</div>
                        </td>
                        <td>
                            <strong>{{ $report->title }}</strong>
                            @if($report->notes)
                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($report->notes, 100) }}</div>
                            @endif
                        </td>
                        <td><span class="badge badge-info">{{ $report->status ?? __('بانتظار المراجعة') }}</span></td>
                        <td>{{ $report->created_at?->format('Y-m-d') }}</td>
                        <td>
                            @if($report->file_url)
                                <a href="{{ $report->file_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info">
                                    <i class="fa fa-external-link"></i> {{ __('الملف') }}
                                </a>
                            @endif
                            <button type="button" class="btn btn-sm btn-clinic-primary btn-review-report"
                                    data-toggle="modal"
                                    data-target="#reviewReportModal"
                                    data-action="{{ route('clinic.lab-reports.review', $report->id) }}"
                                    data-title="{{ $report->title }}">
                                <i class="fa fa-commenting"></i> {{ __('تقييم الطبيب') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا توجد تقارير تحاليل أو أشعة واردة.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reports instanceof \Illuminate\Pagination\AbstractPaginator)
        <div class="mt-3">{{ $reports->links() }}</div>
    @endif
</div>

<div class="modal fade" id="reviewReportModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="reviewReportForm" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="reviewReportTitle">{{ __('تقييم التقرير الطبي') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('تقييم وملاحظات الطبيب') }} *</label>
                    <textarea name="doctor_notes" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ وإرسال للمريض') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    $('.btn-review-report').on('click', function () {
        $('#reviewReportForm').attr('action', $(this).data('action'));
        $('#reviewReportTitle').text($(this).data('title'));
    });
});
</script>
@endpush

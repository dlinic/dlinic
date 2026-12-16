@extends('layouts.clinic.app')

@section('title', __('جداول العمل والفروع'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-clock-o"></i> {{ __('جداول العمل الأسبوعية والفروع والاستثناءات') }}</h1>
        <p>{{ __('إدارة مواعيد عمل العيادة بالفروع المختلفة والإجازات الاستثنائية.') }}</p>
    </div>
</div>

<div class="row">
    {{-- Branch Schedules --}}
    <div class="col-lg-8 mb-4">
        <div class="tile">
            <h4 class="tile-title border-bottom pb-2">{{ __('جدول العمل الأسبوعي للفرع') }}</h4>

            @php $branches = $data['branches'] ?? []; @endphp
            @if(empty($branches))
                <div class="alert alert-warning">{{ __('لا توجد فروع مسجلة للعيادة بعد.') }}</div>
            @else
                <div class="form-group">
                    <label>{{ __('اختر الفرع') }}</label>
                    <select id="scheduleBranchSelect" class="form-control">
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}">{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row mb-3">
                    <div class="col-md-4">
                        <label>{{ __('مدة الكشف (دقيقة)') }}</label>
                        <input type="number" id="slotDurationInput" class="form-control" value="20" min="5" max="180">
                    </div>
                    <div class="col-md-4">
                        <label>{{ __('السعة القصوى للفترة') }}</label>
                        <input type="number" id="capacityInput" class="form-control" value="1" min="1" max="100">
                    </div>
                </div>

                @php
                    $days = [
                        'saturday' => __('السبت'),
                        'sunday' => __('الأحد'),
                        'monday' => __('الاثنين'),
                        'tuesday' => __('الثلاثاء'),
                        'wednesday' => __('الأربعاء'),
                        'thursday' => __('الخميس'),
                        'friday' => __('الجمعة'),
                    ];
                @endphp
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>{{ __('اليوم') }}</th>
                                <th>{{ __('مفتوح؟') }}</th>
                                <th>{{ __('من') }}</th>
                                <th>{{ __('إلى') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($days as $dayKey => $dayLabel)
                                <tr data-day-row="{{ $dayKey }}">
                                    <td class="font-weight-bold">{{ $dayLabel }}</td>
                                    <td>
                                        <input type="checkbox" class="day-open-toggle" data-day="{{ $dayKey }}" checked>
                                    </td>
                                    <td><input type="time" class="form-control form-control-sm day-start" value="09:00"></td>
                                    <td><input type="time" class="form-control form-control-sm day-end" value="17:00"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="button" class="btn btn-clinic-primary" id="saveScheduleBtn">
                    <i class="fa fa-save"></i> {{ __('حفظ جدول الفرع') }}
                </button>
            @endif
        </div>
    </div>

    {{-- Exceptions --}}
    <div class="col-lg-4 mb-4">
        <div class="tile">
            <h4 class="tile-title border-bottom pb-2">{{ __('الإجازات والاستثناءات') }}</h4>
            <form id="exceptionForm" class="mb-3">
                <div class="form-group">
                    <label>{{ __('الفرع') }}</label>
                    <select name="branch_id" class="form-control" required>
                        @foreach($branches as $b)
                            <option value="{{ $b['id'] }}">{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>{{ __('التاريخ') }}</label>
                    <input type="date" name="date" class="form-control" min="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-group">
                    <label>{{ __('السبب') }}</label>
                    <input type="text" name="reason" class="form-control" placeholder="{{ __('إجازة رسمية / مؤتمر...') }}" required>
                </div>
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="isClosedCheck" name="is_closed" value="1" checked>
                    <label class="custom-control-label" for="isClosedCheck">{{ __('إغلاق كامل في هذا اليوم') }}</label>
                </div>
                <button type="submit" class="btn btn-outline-danger btn-block">{{ __('إضافة استثناء') }}</button>
            </form>

            <h6 class="font-weight-bold">{{ __('الاستثناءات الحالية') }}</h6>
            <ul class="list-group list-group-flush">
                @forelse(($data['exceptions'] ?? []) as $exc)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <strong>{{ $exc['date'] }}</strong> — {{ $exc['branch_name'] ?? '' }}
                            <div class="small text-muted">{{ $exc['reason'] ?? '' }}</div>
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-danger delete-exception-btn" data-id="{{ $exc['id'] }}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </li>
                @empty
                    <li class="list-group-item text-muted px-0">{{ __('لا توجد استثناءات مسجلة.') }}</li>
                @endforelse
            </ul>
        </div>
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

    $('#saveScheduleBtn').on('click', function () {
        var branchId = $('#scheduleBranchSelect').val();
        var slotDuration = parseInt($('#slotDurationInput').val() || '20', 10);
        var capacity = parseInt($('#capacityInput').val() || '1', 10);
        var schedules = [];
        $('tr[data-day-row]').each(function () {
            var $r = $(this);
            var isOpen = $r.find('.day-open-toggle').is(':checked');
            if (isOpen) {
                schedules.push({
                    day_of_week: $r.data('day-row'),
                    start_time: $r.find('.day-start').val(),
                    end_time: $r.find('.day-end').val(),
                    slot_duration: slotDuration,
                    capacity: capacity,
                    is_active: true
                });
            }
        });

        fetch('/api/v1/schedules', {
            method: 'POST',
            headers: apiHeaders,
            body: JSON.stringify({ branch_id: parseInt(branchId, 10), schedules: schedules })
        }).then(function (r) { return r.json(); })
          .then(function (res) {
              if (res.success) toastr.success(res.message || @json(__('تم حفظ الجدول')));
              else toastr.error(res.message || @json(__('تعذر الحفظ')));
          }).catch(function () { toastr.error(@json(__('خطأ في الاتصال'))); });
    });

    $('#exceptionForm').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        var payload = {
            branch_id: parseInt(fd.get('branch_id'), 10),
            date: fd.get('date'),
            reason: fd.get('reason'),
            is_closed: $('#isClosedCheck').is(':checked')
        };
        fetch('/api/v1/schedules/exceptions', {
            method: 'POST',
            headers: apiHeaders,
            body: JSON.stringify(payload)
        }).then(function (r) { return r.json(); })
          .then(function (res) {
              if (res.success) { toastr.success(res.message || @json(__('تمت الإضافة'))); setTimeout(function () { location.reload(); }, 500); }
              else toastr.error(res.message || @json(__('تعذر الحفظ')));
          });
    });

    $('.delete-exception-btn').on('click', function () {
        var id = $(this).data('id');
        fetch('/api/v1/schedules/exceptions/' + encodeURIComponent(id), {
            method: 'DELETE',
            headers: apiHeaders
        }).then(function (r) { return r.json(); })
          .then(function (res) {
              if (res.success) { toastr.success(res.message || @json(__('تم الحذف'))); setTimeout(function () { location.reload(); }, 400); }
              else toastr.error(res.message || @json(__('تعذر الحذف')));
          });
    });
});
</script>
@endpush

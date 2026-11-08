@extends('layouts.admin.app')

@section('title', 'تفاصيل الشكوى والتحقيق')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-gavel"></i> ملف التحقيق في الشكوى #{{ $dispute->id }}</h1>
            <p>متابعة تفاصيل النزاع بين المريض والعيادة واتخاذ القرار الإداري</p>
        </div>
        <ul class="app-breadcrumb breadcrumb">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.disputes.index') }}">الشكاوى والنزاعات</a></li>
            <li class="breadcrumb-item active">شكوى #{{ $dispute->id }}</li>
        </ul>
    </div>

    <div class="row">
        <!-- Left Column: Details -->
        <div class="col-md-7">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2">بيانات النزاع وموضوع الشكوى</h3>
                <div class="tile-body">
                    <div class="form-group">
                        <label class="font-weight-bold">موضوع الشكوى:</label>
                        <h4 class="text-primary">{{ $dispute->subject }}</h4>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">تفاصيل الشكوى من المريض:</label>
                        <div class="p-3 bg-light rounded border">
                            {{ $dispute->description }}
                        </div>
                    </div>

                    <table class="table table-bordered mt-3">
                        <tr>
                            <th style="width: 35%;">نوع الشكوى</th>
                            <td>
                                <span class="badge badge-secondary">
                                    {{ match($dispute->dispute_type) {
                                        'refund'          => 'استرداد مالي',
                                        'medical_service' => 'خدمة طبية',
                                        'delay'           => 'تأخير في الموعد',
                                        'behavior'        => 'سلوك أو تعامل',
                                        default           => 'شكوى عامة'
                                    } }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>المريض الشاكي</th>
                            <td>
                                <strong>{{ $dispute->patient?->name ?? 'مريض غير مسجل' }}</strong>
                                @if($dispute->patient?->phone)
                                    <span class="d-block text-muted" dir="ltr">هاتف: {{ $dispute->patient->phone }}</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>العيادة المشكو ضدها</th>
                            <td>
                                <strong>{{ $dispute->clinic?->name ?? 'غير محددة' }}</strong>
                                @if($dispute->clinic?->doctor_name)
                                    <span class="d-block text-muted">الطبيب المسؤول: {{ $dispute->clinic->doctor_name }} ({{ $dispute->clinic->doctor_phone }})</span>
                                @endif
                            </td>
                        </tr>
                        @if($dispute->appointment)
                        <tr>
                            <th>الموعد المرتبط</th>
                            <td>
                                موعد رقم #{{ $dispute->appointment->id }}
                                @if($dispute->appointment->service)
                                    - خدمة: {{ $dispute->appointment->service->name }} ({{ number_format($dispute->appointment->service->price, 2) }} ج.م)
                                @endif
                            </td>
                        </tr>
                        @endif
                        <tr>
                            <th>تاريخ تقديم الشكوى</th>
                            <td dir="ltr" class="text-right">{{ $dispute->created_at?->format('Y-m-d H:i') }} ({{ $dispute->created_at?->diffForHumans() }})</td>
                        </tr>
                        @if($dispute->resolved_at)
                        <tr>
                            <th>تاريخ إغلاق النزاع</th>
                            <td dir="ltr" class="text-right">{{ $dispute->resolved_at?->format('Y-m-d H:i') }} بواسطة {{ $dispute->resolver?->name ?? 'الإدارة' }}</td>
                        </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Administrative Decision & Resolution -->
        <div class="col-md-5">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2"><i class="fa fa-legal text-warning"></i> قرار الإدارة والمتابعة</h3>
                <div class="tile-body">
                    <form method="POST" action="{{ route('admin.disputes.update', $dispute) }}">
                        @csrf
                        @method('PUT')

                        <!-- Status -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">حالة الشكوى والنزاع <span class="text-danger">*</span></label>
                            <select name="status" class="form-control" required>
                                <option value="open" {{ old('status', $dispute->status) === 'open' ? 'selected' : '' }}>مفتوحة جديدة (Open)</option>
                                <option value="under_review" {{ old('status', $dispute->status) === 'under_review' ? 'selected' : '' }}>قيد المراجعة والتحقيق مع العيادة (Under Review)</option>
                                <option value="resolved" {{ old('status', $dispute->status) === 'resolved' ? 'selected' : '' }}>تمت التسوية والحل (Resolved)</option>
                                <option value="rejected" {{ old('status', $dispute->status) === 'rejected' ? 'selected' : '' }}>شكوى مرفوضة / غير صحيحة (Rejected)</option>
                            </select>
                        </div>

                        <!-- Priority -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">درجة الأولوية <span class="text-danger">*</span></label>
                            <select name="priority" class="form-control" required>
                                <option value="urgent" {{ old('priority', $dispute->priority) === 'urgent' ? 'selected' : '' }}>عاجل جداً (Urgent)</option>
                                <option value="high" {{ old('priority', $dispute->priority) === 'high' ? 'selected' : '' }}>مرتفع (High)</option>
                                <option value="medium" {{ old('priority', $dispute->priority) === 'medium' ? 'selected' : '' }}>متوسط (Medium)</option>
                                <option value="low" {{ old('priority', $dispute->priority) === 'low' ? 'selected' : '' }}>منخفض (Low)</option>
                            </select>
                        </div>

                        <!-- Admin Notes -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">ملاحظات التحقيق والقرار الإداري</label>
                            <textarea name="admin_notes" rows="6" class="form-control" 
                                      placeholder="سجل تفاصيل التواصل مع العيادة أو المريض، الإجراء المتخذ، أو قرار الاسترداد...">{{ old('admin_notes', $dispute->admin_notes) }}</textarea>
                            <small class="form-text text-muted">هذه الملاحظات داخلية لإدارة المنصة لتوثيق خطوات حل المشكلة.</small>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <a href="{{ route('admin.disputes.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-right"></i> رجوع
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> حفظ القرار والملاحظات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

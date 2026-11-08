@extends('layouts.admin.app')

@section('title', 'مركز النزاعات وشكاوى المرضى (Dispute Center)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-gavel text-danger"></i> مركز الشكاوى والنزاعات (Dispute Center)</h1>
            <p>استقبال شكاوى وبلاغات المرضى ضد العيادات، متابعة نزاعات الاسترداد المالي، والتحقيق الإداري</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">الشكاوى والنزاعات</li>
        </ul>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="widget-small primary coloured-icon">
                <i class="icon fa fa-balance-scale fa-3x"></i>
                <div class="info">
                    <h4>إجمالي النزاعات</h4>
                    <p><b>{{ number_format($stats['total']) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small danger coloured-icon">
                <i class="icon fa fa-exclamation-circle fa-3x"></i>
                <div class="info">
                    <h4>شكاوى مفتوحة جديدة</h4>
                    <p><b>{{ number_format($stats['open']) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-clock-o fa-3x"></i>
                <div class="info">
                    <h4>قيد التحقيق والمراجعة</h4>
                    <p><b>{{ number_format($stats['under_review']) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small success coloured-icon">
                <i class="icon fa fa-check-circle fa-3x"></i>
                <div class="info">
                    <h4>تم حلها وتسويتها</h4>
                    <p><b>{{ number_format($stats['resolved']) }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.disputes.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <input type="text" name="search" class="form-control" placeholder="بحث بالموضوع أو اسم المريض..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="status" class="form-control">
                                    <option value="">كل حالات الشكاوى</option>
                                    <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>مفتوحة جديدة</option>
                                    <option value="under_review" {{ request('status') === 'under_review' ? 'selected' : '' }}>قيد التحقيق</option>
                                    <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>تم الحل</option>
                                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>مرفوضة</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <select name="priority" class="form-control">
                                    <option value="">جميع الأولويات</option>
                                    <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>عاجل جداً</option>
                                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>مرتفع</option>
                                    <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>متوسط</option>
                                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>منخفض</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <select name="clinic_id" class="form-control">
                                    <option value="">كل العيادات</option>
                                    @foreach($clinics as $clinic)
                                        <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>
                                            {{ $clinic->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> تصفية</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>المريض الشاكي</th>
                                    <th>العيادة المشكو ضدها</th>
                                    <th>نوع الشكوى</th>
                                    <th>الموضوع</th>
                                    <th>الأولوية</th>
                                    <th>حالة النزاع</th>
                                    <th>تاريخ الشكوى</th>
                                    <th style="width: 130px;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($disputes as $dispute)
                                    <tr>
                                        <td>{{ $loop->iteration + ($disputes->currentPage() - 1) * $disputes->perPage() }}</td>
                                        <td>
                                            <strong>{{ $dispute->patient?->name ?? 'مريض' }}</strong>
                                            @if($dispute->patient?->phone)
                                                <span class="d-block small text-muted" dir="ltr">{{ $dispute->patient->phone }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="font-weight-bold">{{ $dispute->clinic?->name ?? '-' }}</span>
                                        </td>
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
                                        <td>
                                            <strong>{{ $dispute->subject }}</strong>
                                            <p class="small text-muted mb-0">{{ Str::limit($dispute->description, 50) }}</p>
                                        </td>
                                        <td>
                                            <span class="badge {{ $dispute->priority_badge }}">{{ strtoupper($dispute->priority) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge {{ $dispute->status_badge }}">{{ $dispute->status_label }}</span>
                                        </td>
                                        <td dir="ltr" class="text-right">{{ $dispute->created_at?->format('Y-m-d') }}</td>
                                        <td>
                                            <a class="btn btn-sm btn-info" href="{{ route('admin.disputes.show', $dispute) }}" title="متابعة الشكوى">
                                                <i class="fa fa-folder-open"></i> تفاصيل
                                            </a>
                                            <form method="POST" action="{{ route('admin.disputes.destroy', $dispute) }}" class="d-inline" onsubmit="return confirm('هل تريد حذف سجل هذه الشكوى؟');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="حذف">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            <i class="fa fa-check-circle fa-3x mb-2 text-success d-block"></i>
                                            لا توجد أي شكاوى أو نزاعات مسجلة مطابقة للبحث.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $disputes->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

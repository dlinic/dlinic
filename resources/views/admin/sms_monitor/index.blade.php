@extends('layouts.admin.app')

@section('title', 'مراقبة استهلاك الـ SMS ومكافحة هجمات الـ OTP')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-envelope-o"></i> مراقبة بوابة الرسائل (SMS & OTP Monitor)</h1>
            <p>متابعة رصيد بوابات الإرسال ومعدل استهلاك رسائل التحقق (OTP) وحظر الأرقام المشبوهة (Anti-Spam Guard)</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">مراقبة الـ SMS</li>
        </ul>
    </div>

    <!-- Gateway Health & KPI Row -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="widget-small {{ $twilioConfigured ? 'primary' : 'danger' }} coloured-icon">
                <i class="icon fa fa-commenting fa-3x"></i>
                <div class="info">
                    <h4>بوابة Twilio SMS</h4>
                    <p><b>{{ $twilioConfigured ? 'متصل وجاهز' : 'غير متصل / ناقص' }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="widget-small {{ $ultramsgConfigured ? 'success' : 'warning' }} coloured-icon">
                <i class="icon fa fa-whatsapp fa-3x"></i>
                <div class="info">
                    <h4>بوابة WhatsApp OTP</h4>
                    <p><b>{{ $ultramsgConfigured ? 'مفعلة' : 'قيد الإعداد' }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="widget-small info coloured-icon">
                <i class="icon fa fa-calendar-check-o fa-3x"></i>
                <div class="info">
                    <h4>رسائل OTP اليوم</h4>
                    <p><b>{{ number_format($todayOtps) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-shield fa-3x"></i>
                <div class="info">
                    <h4>نسبة نجاح التحقق</h4>
                    <p><b>{{ $successRate }}%</b></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Suspicious Activity Detector -->
        <div class="col-md-7">
            <div class="tile">
                <div class="tile-title-w-btn d-flex justify-content-between align-items-center mb-3">
                    <h3 class="title text-danger"><i class="fa fa-exclamation-triangle"></i> الأرقام ذات المحاولات المتكررة (خلال 24 ساعة)</h3>
                    <span class="badge badge-warning">≥ 3 محاولات</span>
                </div>
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered table-sm">
                            <thead class="thead-light">
                                <tr>
                                    <th>رقم الجوال</th>
                                    <th>عدد المحاولات</th>
                                    <th>آخر محاولة</th>
                                    <th>الحالة / إجراء سريع</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($suspiciousNumbers as $item)
                                    @php
                                        $normalizedPhone = preg_replace('/[^\d+]/', '', $item->phone);
                                        $isAlreadyBlocked = isset($blockedPhoneNumbers)
                                            ? ($blockedPhoneNumbers->has($item->phone) || $blockedPhoneNumbers->has($normalizedPhone))
                                            : \App\Models\BlockedPhone::isBlocked($item->phone);
                                    @endphp
                                    <tr class="{{ $item->attempts_count >= 5 ? 'table-danger' : '' }}">
                                        <td><code dir="ltr">{{ $item->phone }}</code></td>
                                        <td>
                                            <span class="badge {{ $item->attempts_count >= 5 ? 'badge-danger' : 'badge-warning' }}">
                                                {{ $item->attempts_count }} طلبات
                                            </span>
                                        </td>
                                        <td><small>{{ \Carbon\Carbon::parse($item->last_attempt_at)->diffForHumans() }}</small></td>
                                        <td>
                                            @if($isAlreadyBlocked)
                                                <span class="badge badge-secondary"><i class="fa fa-ban"></i> محظور بالفعل</span>
                                            @else
                                                <form method="POST" action="{{ route('admin.sms-monitor.block') }}" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="phone" value="{{ $item->phone }}">
                                                    <input type="hidden" name="reason" value="تجاوز عدد المحاولات المسموح به ({{ $item->attempts_count }} محاولة)">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="حظر فوري لهذا الرقم">
                                                        <i class="fa fa-ban"></i> حظر الرقم
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted p-3">
                                            <i class="fa fa-check-circle text-success mr-1"></i> لا توجد أرقام مشبوهة حالياً، معدل الطلبات طبيعي.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manual Block Form & Statistics -->
        <div class="col-md-5">
            <div class="tile">
                <h3 class="tile-title text-primary"><i class="fa fa-ban"></i> حظر رقم هاتف يدوياً (Anti-Spam)</h3>
                <div class="tile-body">
                    <form method="POST" action="{{ route('admin.sms-monitor.block') }}">
                        @csrf
                        <div class="form-group">
                            <label class="control-label font-weight-bold">رقم الهاتف المراد حظره <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" placeholder="مثال: 01012345678 أو +201..." required dir="ltr">
                        </div>
                        <div class="form-group">
                            <label class="control-label font-weight-bold">سبب الحظر <span class="text-danger">*</span></label>
                            <input type="text" name="reason" class="form-control" placeholder="مثال: هجوم تخمين OTP، رسائل غير مصرح بها..." required>
                        </div>
                        <div class="form-group">
                            <label class="control-label font-weight-bold">مدة الحظر (بالأيام)</label>
                            <input type="number" name="expiry_days" class="form-control" placeholder="اتركه فارغاً للحظر الدائم" min="1">
                        </div>
                        <button type="submit" class="btn btn-danger btn-block"><i class="fa fa-lock"></i> إدراج الرقم في القائمة السوداء</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Blocked Numbers Blacklist Table -->
    <div class="tile mt-3">
        <h3 class="tile-title"><i class="fa fa-list"></i> قائمة الأرقام المحظورة حالياً (Blacklisted Phone Numbers)</h3>
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>رقم الجوال المحظور</th>
                            <th>سبب الحظر</th>
                            <th>تاريخ الحظر</th>
                            <th>انتهاء الحظر</th>
                            <th>إلغاء الحظر</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($blockedPhones as $blocked)
                            <tr>
                                <td>{{ $blocked->id }}</td>
                                <td><code dir="ltr">{{ $blocked->phone }}</code></td>
                                <td>{{ $blocked->reason }}</td>
                                <td><small>{{ $blocked->created_at ? $blocked->created_at->format('Y-m-d H:i') : '-' }}</small></td>
                                <td>
                                    @if($blocked->expires_at)
                                        <small>{{ $blocked->expires_at->format('Y-m-d H:i') }}</small>
                                    @else
                                        <span class="badge badge-dark">حظر دائم</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.sms-monitor.unblock', $blocked->id) }}" onsubmit="return confirm('تأكيد رفع الحظر عن هذا الرقم؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="fa fa-unlock"></i> فك الحظر
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted p-3">لا توجد أرقام محظورة حالياً في القائمة السوداء.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $blockedPhones->links() }}
            </div>
        </div>
    </div>
@endsection

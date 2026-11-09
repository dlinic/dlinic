@extends('layouts.admin.app')

@section('title', 'محرك قوالب الإشعارات التلقائية (Push Notification Triggers)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-cogs"></i> محرك قوالب الإشعارات التلقائية (Push Triggers Engine)</h1>
            <p>إدارة وضبط نصوص الإشعارات اللحظية التي يرسلها النظام آلياً لهواتف المرضى والأطباء بناءً على الأحداث</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">قوالب الإشعارات التلقائية</li>
        </ul>
    </div>

    <!-- Info Banner -->
    <div class="alert alert-info shadow-sm mb-4">
        <i class="fa fa-info-circle mr-2"></i>
        <strong>ملاحظة للمدير:</strong> تعمل هذه القوالب كمشغّلات تلقائية (System Triggers) تُرسل إشعارات Push فور حدوث الحدث الطبي (مثل حجز موعد، اقتراب الدور، أو استشارة مرئية). تدعم القوالب الرموز المتغيرة مثل <code>{patient_name}</code> و <code>{time}</code> و <code>{doctor_name}</code>.
    </div>

    <div class="tile mb-4">
        <div class="tile-title-w-btn d-flex justify-content-between align-items-center mb-3">
            <h3 class="title">مشغّلات النظام المتاحة (Active System Triggers)</h3>
        </div>

        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>اسم المشغّل (Trigger)</th>
                            <th>مفتاح النظام (Key)</th>
                            <th>الفئة المستهدفة</th>
                            <th>عنوان الإشعار</th>
                            <th>نص الرسالة التلقائية</th>
                            <th>المتغيرات المدعومة</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $template)
                            <tr>
                                <td>{{ $template->id }}</td>
                                <td><strong>{{ $template->name }}</strong></td>
                                <td><code>{{ $template->trigger_key }}</code></td>
                                <td>
                                    @if($template->target_audience === 'patient')
                                        <span class="badge badge-info"><i class="fa fa-user"></i> المرضى</span>
                                    @elseif($template->target_audience === 'doctor')
                                        <span class="badge badge-warning text-dark"><i class="fa fa-user-md"></i> الأطباء</span>
                                    @else
                                        <span class="badge badge-secondary"><i class="fa fa-users"></i> الجميع</span>
                                    @endif
                                </td>
                                <td>{{ $template->title_template }}</td>
                                <td style="max-width: 320px;">
                                    <small class="text-muted">{{ $template->body_template }}</small>
                                </td>
                                <td>
                                    <small class="text-primary font-italic">{{ $template->variables_hint }}</small>
                                </td>
                                <td>
                                    @if($template->is_active)
                                        <span class="badge badge-success"><i class="fa fa-check-circle"></i> مفعل</span>
                                    @else
                                        <span class="badge badge-danger"><i class="fa fa-times-circle"></i> معطل</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.push-templates.edit', $template->id) }}" class="btn btn-sm btn-primary" title="تعديل القالب">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.push-templates.toggle-status', $template->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $template->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $template->is_active ? 'تعطيل' : 'تفعيل' }}">
                                                <i class="fa {{ $template->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">لا توجد قوالب إشعارات مسجلة حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $templates->links() }}
            </div>
        </div>
    </div>
@endsection

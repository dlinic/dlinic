@extends('layouts.admin.app')
@section('title', 'مراقبة الاستشارات اللحظية')
@section('content')
<div class="app-title"><div><h1>مراقبة جودة الاستشارات اللحظية</h1><p>تعتمد الأرقام على سجلات video_calls المتاحة.</p></div></div>
<div class="row"><div class="col-md-4"><div class="widget-small primary"><div class="info"><h4>مكالمات جارية</h4><p><b>{{ $active }}</b></p></div></div></div><div class="col-md-4"><div class="widget-small primary"><div class="info"><h4>دقائق مكتملة هذا الشهر</h4><p><b>{{ number_format($minutes) }}</b></p></div></div></div><div class="col-md-4"><div class="widget-small warning"><div class="info"><h4>معدل المكالمات الفائتة</h4><p><b>{{ $disconnectRate }}%</b></p></div></div></div></div>
<div class="tile"><h3>استهلاك الدقائق حسب العيادة هذا الشهر</h3><table class="table"><thead><tr><th>العيادة</th><th>عدد المكالمات</th><th>الدقائق</th></tr></thead><tbody>@foreach($clinics as $clinic)@php($row=$monthlyByClinic->get($clinic->id))<tr><td>{{ $clinic->name }}</td><td>{{ $row->calls_count ?? 0 }}</td><td>{{ number_format($row->minutes ?? 0) }}</td></tr>@endforeach</tbody></table></div>
<div class="tile"><h3>أحدث الجلسات</h3><table class="table"><thead><tr><th>العيادة</th><th>المريض</th><th>الحالة</th><th>بدأت</th><th>انتهت</th></tr></thead><tbody>@foreach($recentCalls as $call)<tr><td>{{ $call->clinic?->name ?? '—' }}</td><td>{{ $call->patient_name ?? '—' }}</td><td>{{ $call->status }}</td><td>{{ $call->started_at?->format('Y-m-d H:i') ?? '—' }}</td><td>{{ $call->ended_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>@endforeach</tbody></table>{{ $recentCalls->links() }}</div>
<div class="alert alert-info">مقاييس استهلاك السيرفر وإشارات WebRTC لا تُسجلها المنظومة الحالية، لذا لا يمكن عرضها من قاعدة البيانات الموجودة.</div>
@endsection

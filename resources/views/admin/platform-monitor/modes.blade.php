@extends('layouts.admin.app')
@section('title', 'نمط التطبيق')
@section('content')
<div class="app-title"><div><h1>نمط التطبيق لكل عيادة</h1><p>اختر نمط البناء لتطبيق العيادة.</p></div></div>
<div class="tile"><table class="table"><thead><tr><th>العيادة</th><th>اسم التطبيق</th><th>النمط</th><th>حفظ</th></tr></thead><tbody>@forelse($clinics as $app)<tr><td>{{ $app->clinic?->name ?? '—' }}</td><td>{{ $app->app_name }}</td><td colspan="2"><form method="post" action="{{ route('admin.platform-monitor.app-modes.update',$app) }}" class="form-inline">@csrf<select name="app_mode" class="form-control"><option value="white_label" @selected($app->app_mode==='white_label')>تطبيق مخصص (White-label)</option><option value="aggregator" @selected($app->app_mode==='aggregator')>تطبيق مجمع (Aggregator)</option></select><button class="btn btn-primary mx-2">حفظ</button></form></td></tr>@empty<tr><td colspan="4">لا توجد تطبيقات عيادات مهيأة بعد.</td></tr>@endforelse</tbody></table>{{ $clinics->links() }}</div>
@endsection

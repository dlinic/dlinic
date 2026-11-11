@extends('layouts.admin.app')
@section('title', 'طلبات حذف الحسابات')
@section('content')
<div class="app-title"><div><h1>طلبات حذف الحسابات والبيانات</h1><p>راجع الطلب، ثم نفذ الحذف أو سجل الاحتفاظ القانوني.</p></div></div>
<div class="tile"><form method="get" class="form-inline mb-3"><select name="status" class="form-control"><option value="">كل الحالات</option>@foreach(['pending'=>'قيد المراجعة','legal_hold'=>'احتفاظ قانوني','completed'=>'مكتمل','rejected'=>'مرفوض'] as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach</select><button class="btn btn-primary mr-2">تصفية</button></form>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>المريض</th><th>الهاتف</th><th>الحالة</th><th>تاريخ الطلب</th><th>إجراء</th></tr></thead><tbody>
@forelse($requests as $item)<tr><td>{{ $item->patient_name }}</td><td dir="ltr">{{ $item->patient_phone }}</td><td>{{ ['pending'=>'قيد المراجعة','legal_hold'=>'احتفاظ قانوني','completed'=>'مكتمل','rejected'=>'مرفوض'][$item->status] ?? $item->status }}</td><td>{{ $item->created_at->format('Y-m-d H:i') }}</td><td><form method="post" action="{{ route('admin.account-deletion-requests.update',$item) }}" class="d-flex">@csrf<input name="note" class="form-control" placeholder="ملاحظة / سبب الاحتفاظ"><select name="action" class="form-control mx-1"><option value="hold">احتفاظ قانوني</option><option value="complete">تنفيذ الحذف</option><option value="reject">رفض الطلب</option></select><button class="btn btn-sm btn-primary" onclick="return confirm('تأكيد تحديث طلب الحذف؟')">تنفيذ</button></form></td></tr>@empty<tr><td colspan="5" class="text-center">لا توجد طلبات مسجلة.</td></tr>@endforelse
</tbody></table></div>{{ $requests->links() }}</div>
@endsection

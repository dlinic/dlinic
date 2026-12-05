@extends('layouts.admin.app')

@php $isAr = app()->getLocale() === 'ar'; @endphp
@section('title', $isAr ? 'تفاصيل الرسالة' : 'Message Details')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-envelope-open"></i> {{ $message->subject ?: ($isAr ? 'رسالة تواصل #' . $message->id : 'Contact Message #' . $message->id) }}</h1>
            <p>{{ $isAr ? 'من:' : 'From:' }} {{ $message->name }} ({{ $message->email }})</p>
        </div>
        <a href="{{ route('admin.landing-messages.index') }}" class="btn btn-secondary btn-sm">
            <i class="fa fa-arrow-left"></i> {{ $isAr ? 'العودة للرسائل' : 'Back to Messages' }}
        </a>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="tile">
                <h4 class="tile-title">{{ $isAr ? 'نص الرسالة' : 'Message Body' }}</h4>
                <div class="p-3 bg-light rounded border mb-3" style="white-space: pre-wrap; line-height: 1.8;">{{ $message->message }}</div>
                <div class="row small text-muted">
                    <div class="col-md-6"><strong>{{ $isAr ? 'البريد:' : 'Email:' }}</strong> <a href="mailto:{{ $message->email }}" dir="ltr">{{ $message->email }}</a></div>
                    <div class="col-md-6"><strong>{{ $isAr ? 'الهاتف:' : 'Phone:' }}</strong> <span dir="ltr">{{ $message->phone ?: '—' }}</span></div>
                    <div class="col-md-6 mt-2"><strong>{{ $isAr ? 'اللغة:' : 'Locale:' }}</strong> {{ strtoupper($message->locale) }}</div>
                    <div class="col-md-6 mt-2"><strong>{{ $isAr ? 'التاريخ:' : 'Submitted:' }}</strong> {{ $message->created_at?->format('Y-m-d H:i') }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="tile">
                <h4 class="tile-title">{{ $isAr ? 'تحديث الحالة والملاحظات' : 'Update Status & Notes' }}</h4>
                @adminRoute('admin.landing-messages.update')
                    <form method="POST" action="{{ route('admin.landing-messages.update', $message) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label>{{ $isAr ? 'حالة الرسالة' : 'Status' }}</label>
                            <select name="status" class="form-control">
                                <option value="new" @selected($message->status === 'new')>{{ $isAr ? 'جديدة' : 'New' }}</option>
                                <option value="read" @selected($message->status === 'read')>{{ $isAr ? 'مقروءة' : 'Read' }}</option>
                                <option value="replied" @selected($message->status === 'replied')>{{ $isAr ? 'تم الرد' : 'Replied' }}</option>
                                <option value="archived" @selected($message->status === 'archived')>{{ $isAr ? 'مؤرشفة' : 'Archived' }}</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>{{ $isAr ? 'ملاحظات الإدارة' : 'Admin Notes' }}</label>
                            <textarea name="admin_notes" rows="4" class="form-control">{{ $message->admin_notes }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-save"></i> {{ $isAr ? 'حفظ' : 'Save' }}</button>
                    </form>
                @endadminRoute
            </div>
        </div>
    </div>
@endsection

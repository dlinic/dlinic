@extends('layouts.admin.app')

@php $isAr = app()->getLocale() === 'ar'; @endphp
@section('title', $isAr ? 'رسائل صفحة الهبوط' : 'Landing Contact Messages')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-envelope"></i> {{ $isAr ? 'رسائل تواصل صفحة الهبوط' : 'Landing Page Contact Messages' }}</h1>
            <p>{{ $isAr ? 'جميع رسائل واستفسارات الزوار المرسلة من نموذج التواصل.' : 'All visitor inquiries submitted through the landing page contact form.' }}</p>
        </div>
        @adminRoute('admin.landing-page.index')
            <a href="{{ route('admin.landing-page.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-cog"></i> {{ $isAr ? 'إدارة صفحة الهبوط' : 'Landing Page CMS' }}
            </a>
        @endadminRoute
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="tile p-3 mb-2">
                <div class="text-muted small">{{ $isAr ? 'إجمالي الرسائل' : 'Total Messages' }}</div>
                <h3 class="mb-0 font-weight-bold">{{ $counts['all'] }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="tile p-3 mb-2 border-primary">
                <div class="text-primary small">{{ $isAr ? 'رسائل جديدة' : 'New' }}</div>
                <h3 class="mb-0 font-weight-bold text-primary">{{ $counts['new'] }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="tile p-3 mb-2">
                <div class="text-info small">{{ $isAr ? 'مقروءة' : 'Read' }}</div>
                <h3 class="mb-0 font-weight-bold text-info">{{ $counts['read'] }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="tile p-3 mb-2">
                <div class="text-success small">{{ $isAr ? 'تم الرد' : 'Replied' }}</div>
                <h3 class="mb-0 font-weight-bold text-success">{{ $counts['replied'] }}</h3>
            </div>
        </div>
    </div>

    <div class="tile mb-4">
        <form method="GET" action="{{ route('admin.landing-messages.index') }}" class="row align-items-end">
            <div class="col-md-5 form-group mb-md-0">
                <label>{{ $isAr ? 'بحث' : 'Search' }}</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="{{ $isAr ? 'الاسم، البريد، الهاتف، الموضوع...' : 'Name, email, phone, subject...' }}">
            </div>
            <div class="col-md-4 form-group mb-md-0">
                <label>{{ $isAr ? 'الحالة' : 'Status' }}</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">{{ $isAr ? 'الكل' : 'All' }}</option>
                    <option value="new" @selected(request('status') === 'new')>{{ $isAr ? 'جديدة' : 'New' }}</option>
                    <option value="read" @selected(request('status') === 'read')>{{ $isAr ? 'مقروءة' : 'Read' }}</option>
                    <option value="replied" @selected(request('status') === 'replied')>{{ $isAr ? 'تم الرد' : 'Replied' }}</option>
                    <option value="archived" @selected(request('status') === 'archived')>{{ $isAr ? 'مؤرشفة' : 'Archived' }}</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> {{ $isAr ? 'تصفية' : 'Filter' }}</button>
                <a href="{{ route('admin.landing-messages.index') }}" class="btn btn-secondary btn-sm flex-fill">{{ $isAr ? 'إعادة ضبط' : 'Reset' }}</a>
            </div>
        </form>
    </div>

    <div class="tile">
        <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>{{ $isAr ? 'المرسل' : 'Sender' }}</th>
                        <th>{{ $isAr ? 'البريد والهاتف' : 'Email & Phone' }}</th>
                        <th>{{ $isAr ? 'الموضوع والرسالة' : 'Subject & Message' }}</th>
                        <th>{{ $isAr ? 'الحالة' : 'Status' }}</th>
                        <th>{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                        <th>{{ $isAr ? 'إجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $msg)
                        @php
                            $badgeMap = [
                                'new' => 'badge-primary',
                                'read' => 'badge-info',
                                'replied' => 'badge-success',
                                'archived' => 'badge-secondary',
                            ];
                        @endphp
                        <tr>
                            <td>{{ $msg->id }}</td>
                            <td class="font-weight-bold">{{ $msg->name }}</td>
                            <td>
                                <div dir="ltr">{{ $msg->email }}</div>
                                @if($msg->phone)
                                    <div class="small text-muted" dir="ltr">{{ $msg->phone }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="font-weight-bold">{{ $msg->subject ?: ($isAr ? 'بدون موضوع' : 'No subject') }}</div>
                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($msg->message, 80) }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $badgeMap[$msg->status] ?? 'badge-secondary' }}">{{ strtoupper($msg->status) }}</span>
                            </td>
                            <td class="small">{{ $msg->created_at?->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('admin.landing-messages.show', $msg) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    @adminRoute('admin.landing-messages.destroy')
                                        <form method="POST" action="{{ route('admin.landing-messages.destroy', $msg) }}" data-on-submit="return confirm({{ Js::from((string) ($isAr ? 'حذف هذه الرسالة؟' : 'Delete message?')) }})">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button>
                                        </form>
                                    @endadminRoute
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">{{ $isAr ? 'لا توجد رسائل تواصل حتى الآن.' : 'No contact messages yet.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $messages->links() }}</div>
    </div>
@endsection

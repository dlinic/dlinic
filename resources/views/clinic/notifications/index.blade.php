@extends('layouts.clinic.app')

@section('title', __('الإشعارات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-bell"></i> {{ __('مركز الإشعارات') }}</h1>
        <p>{{ __('غير مقروءة:') }} <strong>{{ (int) ($unreadCount ?? 0) }}</strong></p>
    </div>
    <form action="{{ route('clinic.notifications.read-all') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-sm btn-clinic-primary"><i class="fa fa-check-double"></i> {{ __('تحديد الكل كمقروء') }}</button>
    </form>
</div>

<div class="tile">
    @forelse($notifications as $item)
        @php
            $isObj = is_object($item);
            $id = $isObj ? $item->id : ($item['id'] ?? '');
            $payload = $isObj ? (is_array($item->data ?? null) ? $item->data : []) : $item;
            $title = $payload['title'] ?? ($item['title'] ?? __('إشعار'));
            $body = $payload['message'] ?? ($payload['body'] ?? ($item['body'] ?? ''));
            $unread = $isObj ? ($item->read_at === null) : (! empty($item['unread']));
            $time = $isObj ? ($item->created_at?->diffForHumans() ?? '') : ($item['time'] ?? '');
        @endphp
        <div class="d-flex justify-content-between align-items-center border-bottom py-3 {{ $unread ? 'bg-light px-2 rounded' : '' }}">
            <div>
                <div class="font-weight-bold">
                    {{ $title }}
                    @if($unread)<span class="badge badge-primary ml-1">{{ __('جديد') }}</span>@endif
                </div>
                <div class="text-muted small">{{ $body }}</div>
                <small class="text-muted">{{ $time }}</small>
            </div>
            <div class="d-flex gap-2">
                @if($unread && $id)
                    <form action="{{ route('clinic.notifications.read', $id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('تحديد كمقروء') }}</button>
                    </form>
                @endif
                @if($id)
                    <form action="{{ route('clinic.notifications.destroy', $id) }}" method="POST" class="delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-5">{{ __('لا توجد إشعارات حالياً.') }}</div>
    @endforelse
</div>
@endsection

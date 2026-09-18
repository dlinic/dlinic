@extends('layouts.admin.app')

@section('title')
مركز الإشعارات والتنبيهات
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><span class="material-symbols-outlined align-middle ml-1">notifications_active</span> مركز الإشعارات والتنبيهات</h1>
            <p class="text-muted mb-0" style="font-size: 13px;">متابعة فورية لكافة الأحداث الحيوية للعيادات، التطبيقات، والاشتراكات.</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i class="fa fa-home fa-lg"></i></a></li>
            <li class="breadcrumb-item active">الإشعارات</li>
        </ul>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="widget-small primary coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 32px;">notifications</i>
                <div class="info">
                    <h4>الإجمالي</h4>
                    <p><b>{{ $stats['total'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="widget-small danger coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 32px;">mark_email_unread</i>
                <div class="info">
                    <h4>غير المقروءة</h4>
                    <p><b>{{ $stats['unread'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-2 mb-3">
            <div class="widget-small success coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 28px;">add_business</i>
                <div class="info">
                    <h4>العيادات</h4>
                    <p><b>{{ $stats['clinics'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-2 mb-3">
            <div class="widget-small info coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 28px;">phone_android</i>
                <div class="info">
                    <h4>التطبيقات</h4>
                    <p><b>{{ $stats['apps'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-2 mb-3">
            <div class="widget-small warning coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 28px;">schedule</i>
                <div class="info">
                    <h4>الاشتراكات</h4>
                    <p><b>{{ $stats['subscriptions'] }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions & Filter Bar -->
    <div class="tile mb-4 shadow-sm" style="border-radius: 12px;">
        <div class="tile-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Filters Nav -->
                <div class="btn-group btn-group-toggle flex-wrap" data-toggle="buttons">
                    <a href="{{ route('admin.notifications.index') }}" 
                       class="btn btn-sm {{ !request('type') && !request('status') ? 'btn-primary active font-weight-bold' : 'btn-outline-secondary' }}" style="border-radius: 6px; margin: 2px;">
                        الكل ({{ $stats['total'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['status' => 'unread']) }}" 
                       class="btn btn-sm {{ request('status') === 'unread' ? 'btn-danger active font-weight-bold' : 'btn-outline-danger' }}" style="border-radius: 6px; margin: 2px;">
                        غير المقروءة ({{ $stats['unread'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'clinic_created']) }}" 
                       class="btn btn-sm {{ request('type') === 'clinic_created' ? 'btn-success active font-weight-bold' : 'btn-outline-success' }}" style="border-radius: 6px; margin: 2px;">
                        العيادات ({{ $stats['clinics'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'clinic_app_build']) }}" 
                       class="btn btn-sm {{ request('type') === 'clinic_app_build' ? 'btn-info active font-weight-bold' : 'btn-outline-info' }}" style="border-radius: 6px; margin: 2px;">
                        التطبيقات ({{ $stats['apps'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'subscription_alert']) }}" 
                       class="btn btn-sm {{ request('type') === 'subscription_alert' ? 'btn-warning active font-weight-bold' : 'btn-outline-warning' }}" style="border-radius: 6px; margin: 2px;">
                        الاشتراكات ({{ $stats['subscriptions'] }})
                    </a>
                </div>

                <!-- Global Action Buttons -->
                <div class="d-flex gap-2">
                    @if($stats['unread'] > 0)
                        <form action="{{ route('admin.notifications.mark-all-read') }}" method="POST" class="d-inline mr-2">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary font-weight-bold">
                                <span class="material-symbols-outlined align-middle" style="font-size: 16px;">done_all</span> تحديد الكل كمقروء
                            </button>
                        </form>
                    @endif

                    @if($stats['total'] > $stats['unread'])
                        <form action="{{ route('admin.notifications.clear-read') }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من مسح جميع الإشعارات المقروءة؟');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <span class="material-symbols-outlined align-middle" style="font-size: 16px;">delete_sweep</span> مسح المقروء
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="tile shadow-sm" style="border-radius: 12px;">
        <div class="tile-body p-0">
            @if($notifications->count() > 0)
                <div class="list-group list-group-flush">
                    @foreach($notifications as $notification)
                        @php
                            $data = $notification->data;
                            $isUnread = is_null($notification->read_at);
                            $color = $data['color'] ?? 'primary';
                            $icon = $data['icon'] ?? 'notifications';
                            $targetUrl = $data['url'] ?? null;

                            $bgBadgeMap = [
                                'success'   => 'badge-success',
                                'warning'   => 'badge-warning',
                                'danger'    => 'badge-danger',
                                'info'      => 'badge-info',
                                'primary'   => 'badge-primary',
                                'secondary' => 'badge-secondary',
                            ];
                            $badgeClass = $bgBadgeMap[$color] ?? 'badge-primary';
                        @endphp
                        <div class="list-group-item p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 {{ $isUnread ? 'bg-light' : '' }}" style="transition: all 0.2s ease;">
                            <div class="d-flex align-items-start gap-3">
                                <!-- Category Icon Badge -->
                                <div class="badge {{ $badgeClass }} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ml-3 mr-1" style="width: 44px; height: 44px; padding: 0;">
                                    <span class="material-symbols-outlined text-white" style="font-size: 24px;">{{ $icon }}</span>
                                </div>

                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h5 class="mb-0 text-dark font-weight-bold" style="font-size: 15px;">
                                            {{ $data['title'] ?? 'إشعار إداري' }}
                                        </h5>
                                        @if($isUnread)
                                            <span class="badge badge-danger badge-pill" style="font-size: 10px; padding: 3px 8px;">جديد</span>
                                        @endif
                                    </div>
                                    <p class="text-secondary mb-1" style="font-size: 13px; line-height: 1.5;">
                                        {{ $data['message'] ?? '' }}
                                    </p>
                                    <small class="text-muted d-flex align-items-center gap-1" style="font-size: 11px;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">schedule</span>
                                        {{ $notification->created_at ? $notification->created_at->translatedFormat('l j F Y - h:i A') : '' }}
                                        ({{ $notification->created_at ? $notification->created_at->diffForHumans() : '' }})
                                    </small>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="d-flex align-items-center justify-content-end gap-2 mt-2 mt-md-0 flex-shrink-0">
                                @if($targetUrl)
                                    <a href="{{ route('admin.notifications.read', $notification->id) }}" class="btn btn-sm btn-primary px-3 font-weight-bold" style="border-radius: 6px;">
                                        معاينة <span class="material-symbols-outlined align-middle" style="font-size: 15px;">open_in_new</span>
                                    </a>
                                @endif

                                @if($isUnread)
                                    <form action="{{ route('admin.notifications.mark-read', $notification->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="تحديد كمقروء" style="border-radius: 6px;">
                                            <span class="material-symbols-outlined align-middle" style="font-size: 16px;">check</span>
                                        </button>
                                    </form>
                                @endif

                                <form action="{{ route('admin.notifications.destroy', $notification->id) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف هذا الإشعار؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف" style="border-radius: 6px;">
                                        <span class="material-symbols-outlined align-middle" style="font-size: 16px;">delete</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                @if($notifications->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $notifications->appends(request()->query())->links() }}
                    </div>
                @endif
            @else
                <div class="text-center py-5">
                    <span class="material-symbols-outlined text-muted mb-2" style="font-size: 64px; opacity: 0.3;">notifications_off</span>
                    <h4 class="text-dark font-weight-bold">لا توجد إشعارات مطابقة</h4>
                    <p class="text-muted" style="font-size: 13px;">لم يتم العثور على أي تنبيهات في هذا التصنيف حالياً.</p>
                </div>
            @endif
        </div>
    </div>
@endsection

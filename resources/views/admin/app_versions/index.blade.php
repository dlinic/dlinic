@extends('layouts.admin.app')

@section('title', 'إدارة إصدارات التطبيق والتحديث الإجباري')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-code-fork"></i> إدارة إصدارات التطبيق والتحديث الإجباري (Force Update)</h1>
            <p>التحكم في رقم الإصدار الأدنى والروابط لإلزام تطبيقات الموبايل بالتحديث عند وجود ترقيات حرجة</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">إصدارات التطبيق</li>
        </ul>
    </div>

    <div class="mb-3">
        <a class="btn btn-primary" href="{{ route('admin.app-versions.create') }}">
            <i class="fa fa-plus-circle"></i> إضافة قاعدة إصدار جديدة
        </a>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>نظام التشغيل</th>
                                    <th>نوع التطبيق</th>
                                    <th>الإصدار الأدنى المدعوم (Min)</th>
                                    <th>أحدث إصدار متوفر (Latest)</th>
                                    <th>التحديث الإجباري (Force Update)</th>
                                    <th>روابط المتاجر</th>
                                    <th>الحالة</th>
                                    <th style="width: 150px;">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($versions as $version)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="badge badge-primary">{{ strtoupper($version->platform) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">
                                                {{ match($version->app_type) {
                                                    'patient' => 'تطبيق المريض',
                                                    'doctor'  => 'تطبيق الطبيب',
                                                    default   => 'تطبيق موحد / الجميع'
                                                } }}
                                            </span>
                                        </td>
                                        <td>
                                            <code class="font-weight-bold text-danger">{{ $version->min_supported_version }}</code>
                                        </td>
                                        <td>
                                            <code class="font-weight-bold text-success">{{ $version->latest_version }}</code>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.app-versions.toggle-force', $version) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $version->is_force_update ? 'btn-danger' : 'btn-outline-secondary' }}" title="انقر لتغيير الإجبار">
                                                    <i class="fa {{ $version->is_force_update ? 'fa-lock' : 'fa-unlock' }}"></i>
                                                    {{ $version->is_force_update ? 'إجباري نشط' : 'اختياري' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            @if($version->google_play_url)
                                                <a href="{{ $version->google_play_url }}" target="_blank" class="badge badge-success p-1 mr-1" title="Google Play">
                                                    <i class="fa fa-android"></i> Play Store
                                                </a>
                                            @endif
                                            @if($version->app_store_url)
                                                <a href="{{ $version->app_store_url }}" target="_blank" class="badge badge-dark p-1" title="App Store">
                                                    <i class="fa fa-apple"></i> App Store
                                                </a>
                                            @endif
                                            @if(!$version->google_play_url && !$version->app_store_url)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.app-versions.toggle-active', $version) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="badge border-0 {{ $version->is_active ? 'badge-success' : 'badge-danger' }}" style="cursor: pointer;">
                                                    {{ $version->is_active ? 'مفعل' : 'معطل' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <a class="btn btn-sm btn-dark" href="{{ route('admin.app-versions.edit', $version) }}" title="تعديل">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <form action="{{ route('admin.app-versions.destroy', $version) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف قاعدة هذا الإصدار؟');">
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
                                            <i class="fa fa-mobile-phone fa-3x mb-2 d-block"></i>
                                            لم يتم تعيين أي قواعد لإصدارات التطبيق بعد.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $versions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

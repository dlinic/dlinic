@extends('layouts.admin.app')

@section('title', 'مركز الرقابة الطبية على المحتوى (Content Moderation Queue)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-shield"></i> مركز الرقابة الطبية على المحتوى (Content Moderation)</h1>
            <p>مراجعة واعتماد أو حظر الفيديوهات الطبية، الستوريز 24 ساعة، وإجابات استشارات Q&A لحماية المنصة طبياً وقانونياً</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">رقابة المحتوى</li>
        </ul>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-4">
            <div class="widget-small primary coloured-icon">
                <i class="icon fa fa-video-camera fa-3x"></i>
                <div class="info">
                    <h4>الفيديوهات الطبية</h4>
                    <p><b>{{ number_format($stats['total_videos']) }}</b> (المحظور: <span class="text-danger">{{ $stats['banned_videos'] }}</span>)</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="widget-small info coloured-icon">
                <i class="icon fa fa-play-circle fa-3x"></i>
                <div class="info">
                    <h4>حالات الستوريز (24h)</h4>
                    <p><b>{{ number_format($stats['total_stories']) }}</b> (المحظور: <span class="text-danger">{{ $stats['banned_stories'] }}</span>)</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-question-circle fa-3x"></i>
                <div class="info">
                    <h4>استشارات Q&A</h4>
                    <p><b>{{ number_format($stats['total_qa']) }}</b> (المعلقة/المرفوضة: <span class="text-danger">{{ $stats['banned_qa'] }}</span>)</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <ul class="nav nav-tabs user-tabs">
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'videos' ? 'active' : '' }}" href="{{ route('admin.moderation.index', ['tab' => 'videos']) }}">
                            <i class="fa fa-video-camera"></i> الفيديوهات الطبية ({{ $stats['total_videos'] }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'stories' ? 'active' : '' }}" href="{{ route('admin.moderation.index', ['tab' => 'stories']) }}">
                            <i class="fa fa-history"></i> حالات الستوريز 24 ساعة ({{ $stats['total_stories'] }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'qa' ? 'active' : '' }}" href="{{ route('admin.moderation.index', ['tab' => 'qa']) }}">
                            <i class="fa fa-comments"></i> استشارات وأجوبة الأطباء Q&A ({{ $stats['total_qa'] }})
                        </a>
                    </li>
                </ul>

                <div class="tile-body pt-4">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.moderation.index') }}" class="mb-4">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <input type="text" name="search" class="form-control" placeholder="بحث بالكلمات أو العنوان..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="status" class="form-control">
                                    <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>جميع الحالات</option>
                                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>المعتمدة / النشطة فقط</option>
                                    <option value="banned" {{ request('status') === 'banned' ? 'selected' : '' }}>المحظورة / المرفوضة فقط</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="clinic_id" class="form-control">
                                    <option value="">كل العيادات</option>
                                    @foreach($clinics as $clinic)
                                        <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>
                                            {{ $clinic->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> فلترة</button>
                            </div>
                        </div>
                    </form>

                    <!-- Tab 1: Videos -->
                    @if($tab === 'videos')
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>الفيديو / العنوان</th>
                                        <th>العيادة والفرع</th>
                                        <th>المدة</th>
                                        <th>التفاعل</th>
                                        <th>حالة الرقابة</th>
                                        <th>تاريخ الرفع</th>
                                        <th style="width: 220px;">إجراءات الرقابة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $video)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <strong>{{ $video->title ?? 'بدون عنوان' }}</strong>
                                                @if($video->description)
                                                    <p class="small text-muted mb-1">{{ Str::limit($video->description, 50) }}</p>
                                                @endif
                                                @if($video->video_url)
                                                    <a href="{{ $video->video_url }}" target="_blank" class="badge badge-primary">
                                                        <i class="fa fa-play"></i> تشغيل الفيديو
                                                    </a>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{ $video->clinic?->name ?? 'عيادة غير محددة' }}</span>
                                                @if($video->branch)
                                                    <span class="d-block small text-muted">فرع: {{ $video->branch->name }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $video->duration_seconds ?? 0 }} ثانية</td>
                                            <td>
                                                <span class="small d-block"><i class="fa fa-eye text-primary"></i> {{ $video->views_count }} مشاهدة</span>
                                                <span class="small d-block"><i class="fa fa-heart text-danger"></i> {{ $video->likes_count }} إعجاب</span>
                                            </td>
                                            <td>
                                                @if($video->moderation_status === 'banned')
                                                    <span class="badge badge-danger">محظور ومخفي</span>
                                                    @if($video->moderation_reason)
                                                        <span class="d-block small text-danger mt-1">السبب: {{ $video->moderation_reason }}</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-success">معتمد ونشط</span>
                                                @endif
                                            </td>
                                            <td dir="ltr" class="text-right">{{ $video->uploaded_at?->format('Y-m-d') }}</td>
                                            <td>
                                                @if($video->moderation_status === 'banned')
                                                    <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'video', 'id' => $video->id]) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success" title="اعتماد وإلغاء الحظر">
                                                            <i class="fa fa-check"></i> اعتماد
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#banModal-video-{{ $video->id }}" title="حظر الفيديو">
                                                        <i class="fa fa-ban"></i> حظر
                                                    </button>

                                                    <!-- Ban Modal -->
                                                    <div class="modal fade" id="banModal-video-{{ $video->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                        <div class="modal-dialog" role="document">
                                                            <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'video', 'id' => $video->id]) }}">
                                                                @csrf
                                                                <input type="hidden" name="action" value="ban">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title"><i class="fa fa-ban text-danger"></i> حظر الفيديو الطبي</h5>
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <p>أنت على وشك حظر الفيديو: <strong>{{ $video->title }}</strong> ومنع ظهوره للمرضى.</p>
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold">سبب الحظر (سيتم توثيقه في السجل):</label>
                                                                            <textarea name="reason" class="form-control" rows="3" placeholder="مثال: يحتوي على ادعاءات طبية مضللة أو محتوى غير لائق"></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                                                                        <button type="submit" class="btn btn-danger">تأكيد الحظر</button>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endif

                                                <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'video', 'id' => $video->id]) }}" class="d-inline" onsubmit="return confirm('هل تريد حذف الفيديو نهائياً؟');">
                                                    @csrf
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="حذف نهائي">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">لا توجد أي فيديوهات طبية مطابقة للبحث.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <!-- Tab 2: Stories -->
                    @if($tab === 'stories')
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>عنوان الستوري</th>
                                        <th>العيادة والفرع</th>
                                        <th>المشاهدات والإعجاب</th>
                                        <th>الوقت المتبقي</th>
                                        <th>حالة الرقابة</th>
                                        <th>تاريخ النشر</th>
                                        <th style="width: 220px;">إجراءات الرقابة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $story)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <strong>{{ $story->title ?? 'ستوري طبي' }}</strong>
                                                @if($story->video_url)
                                                    <a href="{{ $story->video_url }}" target="_blank" class="badge badge-info d-block mt-1">
                                                        <i class="fa fa-play"></i> معاينة الستوري
                                                    </a>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{ $story->clinic?->name ?? 'عيادة غير محددة' }}</span>
                                            </td>
                                            <td>
                                                <span class="small d-block"><i class="fa fa-eye text-primary"></i> {{ $story->views_count }}</span>
                                                <span class="small d-block"><i class="fa fa-heart text-danger"></i> {{ $story->likes_count }}</span>
                                            </td>
                                            <td>
                                                @if($story->is_expired)
                                                    <span class="badge badge-secondary">منتهية الصلاحية (24h)</span>
                                                @else
                                                    <span class="badge badge-warning">متبقي {{ $story->remaining_hours }} ساعة</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($story->moderation_status === 'banned')
                                                    <span class="badge badge-danger">محظور ومخفي</span>
                                                    @if($story->moderation_reason)
                                                        <span class="d-block small text-danger mt-1">السبب: {{ $story->moderation_reason }}</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-success">معتمد ونشط</span>
                                                @endif
                                            </td>
                                            <td dir="ltr" class="text-right">{{ $story->uploaded_at?->format('Y-m-d H:i') }}</td>
                                            <td>
                                                @if($story->moderation_status === 'banned')
                                                    <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'story', 'id' => $story->id]) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="fa fa-check"></i> اعتماد
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#banModal-story-{{ $story->id }}">
                                                        <i class="fa fa-ban"></i> حظر
                                                    </button>

                                                    <div class="modal fade" id="banModal-story-{{ $story->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                        <div class="modal-dialog" role="document">
                                                            <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'story', 'id' => $story->id]) }}">
                                                                @csrf
                                                                <input type="hidden" name="action" value="ban">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">حظر الستوري الطبي</h5>
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <p>أنت على وشك حظر وإخفاء هذا الستوري فوراً.</p>
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold">سبب الحظر:</label>
                                                                            <textarea name="reason" class="form-control" rows="3" placeholder="محتوى مضلل أو غير لائق"></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                                                                        <button type="submit" class="btn btn-danger">تأكيد الحظر</button>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endif

                                                <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'story', 'id' => $story->id]) }}" class="d-inline" onsubmit="return confirm('هل تريد حذف الستوري نهائياً؟');">
                                                    @csrf
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="حذف">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">لا توجد حالات ستوريز مطابقة للبحث.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <!-- Tab 3: Q&A Consultations -->
                    @if($tab === 'qa')
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>سؤال المريض</th>
                                        <th>إجابة الطبيب</th>
                                        <th>العيادة والتصنيف</th>
                                        <th>حالة النشر</th>
                                        <th>تاريخ الإرسال</th>
                                        <th style="width: 220px;">إجراءات الرقابة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $qa)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <strong>{{ $qa->question }}</strong>
                                                @if($qa->details)
                                                    <p class="small text-muted mb-0">{{ Str::limit($qa->details, 60) }}</p>
                                                @endif
                                            </td>
                                            <td>
                                                @if($qa->answer)
                                                    <div class="p-2 bg-light rounded small border">
                                                        {{ Str::limit($qa->answer, 120) }}
                                                    </div>
                                                @else
                                                    <span class="badge badge-secondary">بانتظار إجابة الطبيب</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{ $qa->clinic?->name ?? 'عام' }}</span>
                                                @if($qa->category)
                                                    <span class="d-block small text-muted">قسم: {{ $qa->category->name }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($qa->is_published)
                                                    <span class="badge badge-success">منشور للجمهور</span>
                                                @elseif($qa->status === 'rejected')
                                                    <span class="badge badge-danger">مرفوض ومحظور</span>
                                                    @if($qa->moderation_reason)
                                                        <span class="d-block small text-danger mt-1">السبب: {{ $qa->moderation_reason }}</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-warning">معلق / قيد المراجعة</span>
                                                @endif
                                            </td>
                                            <td dir="ltr" class="text-right">{{ $qa->created_at?->format('Y-m-d') }}</td>
                                            <td>
                                                @if(!$qa->is_published)
                                                    <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'qa', 'id' => $qa->id]) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success" title="اعتماد ونشر">
                                                            <i class="fa fa-check"></i> اعتماد ونشر
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#banModal-qa-{{ $qa->id }}" title="حظر وإلغاء النشر">
                                                        <i class="fa fa-ban"></i> حظر
                                                    </button>

                                                    <div class="modal fade" id="banModal-qa-{{ $qa->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                        <div class="modal-dialog" role="document">
                                                            <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'qa', 'id' => $qa->id]) }}">
                                                                @csrf
                                                                <input type="hidden" name="action" value="ban">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">حظر الاستشارة الطبية</h5>
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <p>أنت على وشك حظر هذه الاستشارة وإلغاء نشرها فوراً.</p>
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold">سبب الحظر:</label>
                                                                            <textarea name="reason" class="form-control" rows="3" placeholder="محتوى مضلل أو تشخيص غير آمن عبر الإنترنت"></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                                                                        <button type="submit" class="btn btn-danger">تأكيد الحظر</button>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endif

                                                <form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'qa', 'id' => $qa->id]) }}" class="d-inline" onsubmit="return confirm('هل تريد حذف هذه الاستشارة نهائياً؟');">
                                                    @csrf
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="حذف">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">لا توجد استشارات مطابقة للبحث.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="d-flex justify-content-center mt-3">
                        {{ $items->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

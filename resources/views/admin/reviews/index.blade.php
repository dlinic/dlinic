@extends('layouts.admin.app')

@section('title', 'إدارة ومراجعة تقييمات العيادات')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-star text-warning"></i> إدارة التقييمات والمراجعات (Reviews Center)</h1>
            <p>مراقبة تقييمات المرضى للعيادات، حذف التقييمات الكيدية، والتحكم في ظهورها للمرضى</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">التقييمات والمراجعات</li>
        </ul>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="widget-small primary coloured-icon">
                <i class="icon fa fa-comments fa-3x"></i>
                <div class="info">
                    <h4>إجمالي التقييمات</h4>
                    <p><b>{{ number_format($stats['total_reviews']) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-star fa-3x"></i>
                <div class="info">
                    <h4>متوسط التقييم العام</h4>
                    <p><b>{{ $stats['avg_rating'] }} / 5.0</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small danger coloured-icon">
                <i class="icon fa fa-thumbs-down fa-3x"></i>
                <div class="info">
                    <h4>تقييمات سلبية (1-2★)</h4>
                    <p><b>{{ number_format($stats['negative_reviews']) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small info coloured-icon">
                <i class="icon fa fa-eye-slash fa-3x"></i>
                <div class="info">
                    <h4>المخفية (الكيدية)</h4>
                    <p><b>{{ number_format($stats['hidden_reviews']) }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Table & Filters -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.reviews.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <input type="text" name="search" class="form-control" placeholder="بحث بالتعليق أو اسم المريض..." value="{{ request('search') }}">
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
                                <select name="rating" class="form-control">
                                    <option value="">جميع النجوم</option>
                                    <option value="5" {{ request('rating') === '5' ? 'selected' : '' }}>5 نجوم ★★★★★</option>
                                    <option value="4" {{ request('rating') === '4' ? 'selected' : '' }}>4 نجوم ★★★★☆</option>
                                    <option value="3" {{ request('rating') === '3' ? 'selected' : '' }}>3 نجوم ★★★☆☆</option>
                                    <option value="negative" {{ request('rating') === 'negative' ? 'selected' : '' }}>سلبي (1-2★ فقط)</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <select name="status" class="form-control">
                                    <option value="">حالة الظهور</option>
                                    <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>منشور للجمهور</option>
                                    <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>مخفي / كيدي</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> تصفية</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>المريض</th>
                                    <th>العيادة المُقيَّمة</th>
                                    <th>التقييم</th>
                                    <th>تعليق المريض</th>
                                    <th>تاريخ التقييم</th>
                                    <th>حالة النشر</th>
                                    <th style="width: 200px;">إجراءات الإدارة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($reviews as $review)
                                    <tr>
                                        <td>{{ $loop->iteration + ($reviews->currentPage() - 1) * $reviews->perPage() }}</td>
                                        <td>
                                            <strong>{{ $review->patient?->name ?? 'مريض غير مسجل' }}</strong>
                                            @if($review->patient?->phone)
                                                <span class="d-block small text-muted" dir="ltr">{{ $review->patient->phone }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="font-weight-bold">{{ $review->clinic?->name ?? '-' }}</span>
                                            @if($review->appointment)
                                                <span class="d-block small text-muted">موعد #{{ $review->appointment->id }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="text-warning font-weight-bold" style="font-size: 16px;">
                                                @for($i = 1; $i <= 5; $i++)
                                                    {{ $i <= $review->rating ? '★' : '☆' }}
                                                @endfor
                                            </span>
                                            <span class="small font-weight-bold ml-1">({{ $review->rating }}/5)</span>
                                        </td>
                                        <td>
                                            <p class="mb-1">{{ $review->comment ?: 'لا يوجد تعليق مكتوب' }}</p>
                                            @if($review->moderation_note)
                                                <div class="alert alert-danger py-1 px-2 mb-0 small">
                                                    <strong>ملاحظة الإدارة:</strong> {{ $review->moderation_note }}
                                                </div>
                                            @endif
                                        </td>
                                        <td dir="ltr" class="text-right">{{ $review->created_at?->format('Y-m-d') }}</td>
                                        <td>
                                            @if($review->is_published)
                                                <span class="badge badge-success">منشور</span>
                                            @else
                                                <span class="badge badge-danger">مخفي (كيدي)</span>
                                            @endif
                                        </td>
                                        <td>
                                            <!-- Toggle publish -->
                                            <form method="POST" action="{{ route('admin.reviews.toggle-publish', $review) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $review->is_published ? 'btn-outline-danger' : 'btn-outline-success' }}" 
                                                        title="{{ $review->is_published ? 'إخفاء التقييم' : 'إظهار التقييم' }}">
                                                    <i class="fa {{ $review->is_published ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                                    {{ $review->is_published ? 'إخفاء' : 'إظهار' }}
                                                </button>
                                            </form>

                                            <!-- Moderation Note Modal Button -->
                                            <button type="button" class="btn btn-sm btn-dark" data-toggle="modal" data-target="#noteModal-{{ $review->id }}" title="ملاحظة رقابية">
                                                <i class="fa fa-sticky-note"></i>
                                            </button>

                                            <!-- Delete Review -->
                                            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا التقييم نهائياً من قاعدة البيانات؟');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="حذف نهائي">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>

                                            <!-- Note Modal -->
                                            <div class="modal fade" id="noteModal-{{ $review->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                <div class="modal-dialog" role="document">
                                                    <form method="POST" action="{{ route('admin.reviews.update-moderation', $review) }}">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">إدارة التقييم #{{ $review->id }}</h5>
                                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold">حالة النشر:</label>
                                                                    <select name="is_published" class="form-control">
                                                                        <option value="1" {{ $review->is_published ? 'selected' : '' }}>منشور للجمهور</option>
                                                                        <option value="0" {{ !$review->is_published ? 'selected' : '' }}>إخفاء التقييم (كيدي / غير لائق)</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="font-weight-bold">سبب الإخفاء / ملاحظة الإدارة:</label>
                                                                    <textarea name="moderation_note" class="form-control" rows="3" placeholder="اكتب سبب اعتبار هذا التقييم كيدي...">{{ $review->moderation_note }}</textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                                                                <button type="submit" class="btn btn-primary">حفظ الملاحظة</button>
                                                            </div>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <i class="fa fa-star-half-o fa-3x mb-2 d-block"></i>
                                            لا توجد تقييمات مطابقة لخيارات البحث.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $reviews->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

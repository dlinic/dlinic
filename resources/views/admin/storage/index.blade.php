@extends('layouts.admin.app')

@section('title', 'التخزين السحابي (Cloudflare R2) وضغط الوسائط')

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-cloud"></i> {{ __('التخزين السحابي (Cloudflare R2) وضغط الوسائط') }}</h1>
        <p class="text-muted mb-0">{{ __('إدارة ربط R2، مراقبة حد الـ 10 جيجابايت المجاني، التخزين المؤقت لمرفقات الشات بنمط واتساب، وضغط الصور والفيديوهات') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb side">
        <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('الرئيسية') }}</a>@endadminRoute</li>
        <li class="breadcrumb-item active">{{ __('التخزين السحابي (R2)') }}</li>
    </ul>
</div>

<!-- Top KPI Summary -->
<div class="row mb-4" data-admin-kpi-grid>
    <div class="col-md-3 mb-3 mb-md-0">
        <div class="tile p-3 mb-0 border-start border-primary h-100" data-admin-kpi-real style="border-inline-start: 4px solid #009688 !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-1 font-weight-bold">{{ __('وضع التخزين النشط') }}</h6>
                    <h4 class="mb-0">
                        @if($isR2Enabled)
                            <span class="badge badge-success px-2 py-1"><i class="fa fa-cloud"></i> Cloudflare R2</span>
                        @else
                            <span class="badge badge-secondary px-2 py-1"><i class="fa fa-hdd-o"></i> {{ __('تخزين محلي (Local)') }}</span>
                        @endif
                    </h4>
                </div>
                <div class="text-primary h2 mb-0"><i class="fa fa-server"></i></div>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="compact" />
    </div>

    <div class="col-md-3 mb-3 mb-md-0">
        <div class="tile p-3 mb-0 h-100" data-admin-kpi-real style="border-inline-start: 4px solid {{ $quota['is_alert'] ? '#dc3545' : '#17a2b8' }} !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-1 font-weight-bold">{{ __('استهلاك الباقة المجانية') }}</h6>
                    <h4 class="mb-0 font-weight-bold text-dark" dir="ltr">{{ $quota['formatted_used'] }} / {{ $quota['formatted_limit'] }}</h4>
                    <small class="{{ $quota['is_alert'] ? 'text-danger font-weight-bold' : 'text-muted' }}">{{ __(':percent% مستخدم (:files ملف نشط)', ['percent' => $quota['usage_percent'], 'files' => $quota['total_files']]) }}</small>
                </div>
                <div class="{{ $quota['is_alert'] ? 'text-danger' : 'text-info' }} h2 mb-0"><i class="fa fa-pie-chart"></i></div>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="compact" />
    </div>

    <div class="col-md-3 mb-3 mb-md-0">
        <div class="tile p-3 mb-0 h-100" data-admin-kpi-real style="border-inline-start: 4px solid #28a745 !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-1 font-weight-bold">{{ __('المساحة الموفرة بالضغط') }}</h6>
                    <h4 class="mb-0 font-weight-bold text-success" dir="ltr">{{ $quota['formatted_saved'] }}</h4>
                    <small class="text-muted">{{ __('توفير :percent% • :files ملف محذوف', ['percent' => $quota['saved_percent'], 'files' => $quota['purged_files']]) }}</small>
                </div>
                <div class="text-success h2 mb-0"><i class="fa fa-compress"></i></div>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="compact" />
    </div>

    <div class="col-md-3">
        <div class="tile p-3 mb-0 h-100" data-admin-kpi-real style="border-inline-start: 4px solid #6c757d !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-1 font-weight-bold">{{ __('محركات الضغط بالسيرفر') }}</h6>
                    <div class="small">
                        <span class="badge {{ $gdWebpAvailable ? 'badge-success' : 'badge-danger' }}">GD WebP: {{ $gdWebpAvailable ? __('متاح') : __('غير متاح') }}</span>
                        <span class="badge {{ $ffmpegAvailable ? 'badge-success' : 'badge-warning text-dark' }} mt-1">FFmpeg: {{ $ffmpegAvailable ? __('متاح') : __('غير مثبت') }}</span>
                    </div>
                </div>
                <div class="text-secondary h2 mb-0"><i class="fa fa-cogs"></i></div>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="compact" />
    </div>
</div>

<!-- Quota Progress & Breakdown -->
<div class="tile mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
        <h3 class="tile-title mb-0"><i class="fa fa-bar-chart text-primary"></i> {{ __('مراقبة استهلاك الـ :gb جيجابايت', ['gb' => $settings['media_quota_limit_gb']]) }}</h3>
        <span class="badge {{ $quota['is_alert'] ? 'badge-danger' : 'badge-info' }} px-3 py-2">
            {{ __('التنبيه التلقائي عند :percent%', ['percent' => $quota['alert_percent']]) }}
        </span>
    </div>
    <div class="progress mb-3" style="height: 22px;">
        <div class="progress-bar {{ $quota['is_alert'] ? 'bg-danger' : ($quota['usage_percent'] > 50 ? 'bg-warning' : 'bg-success') }} font-weight-bold"
             role="progressbar"
             style="width: {{ max(2, min(100, $quota['usage_percent'])) }}%;"
             aria-valuenow="{{ $quota['usage_percent'] }}"
             aria-valuemin="0"
             aria-valuemax="100">
            {{ $quota['usage_percent'] }}%
        </div>
    </div>
    <div class="row">
        @foreach($quota['categories'] as $cat)
            <div class="col-md-4 col-lg-2 mb-2">
                <div class="p-2 border rounded bg-light h-100">
                    <div class="small text-muted font-weight-bold">{{ __($cat['label']) }}</div>
                    <div class="h5 mb-0 mt-1 font-weight-bold text-dark" dir="ltr">{{ $cat['formatted_size'] }}</div>
                    <small class="text-muted">{{ __(':files ملف نشط', ['files' => $cat['files_count']]) }}</small>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="row">
    <!-- Settings Form -->
    <div class="col-lg-8">
        <div class="tile">
            <h3 class="tile-title border-bottom pb-2"><i class="fa fa-sliders text-primary"></i> {{ __('إعدادات الربط والضغط والتخزين المؤقت لمرفقات الشات') }}</h3>

            @adminRoute('admin.storage.update')
            <form action="{{ route('admin.storage.update') }}" method="POST">
                @csrf

                <!-- Section 1: Cloudflare R2 -->
                <div class="p-3 mb-4 rounded border {{ $isR2Enabled ? 'border-success bg-light' : 'border-secondary bg-light' }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="media_r2_enabled" value="0">
                            <input type="checkbox" class="custom-control-input" id="media_r2_enabled" name="media_r2_enabled" value="1" @checked(old('media_r2_enabled', $settings['media_r2_enabled'] ?? '0'))>
                            <label class="custom-control-label font-weight-bold text-dark" for="media_r2_enabled" style="font-size: 16px; cursor: pointer;">
                                {{ __('تفعيل التخزين السحابي على Cloudflare R2') }}
                            </label>
                        </div>
                        @adminRoute('admin.storage.test')
                        <button type="button" id="btnTestR2Connection" class="btn btn-sm btn-outline-primary">
                            <i class="fa fa-plug"></i> {{ __('اختبار الاتصال بـ R2') }}
                        </button>
                        @endadminRoute
                    </div>
                    <small class="text-muted d-block">{{ __('عند الإيقاف، يرجع النظام تلقائياً للتخزين المحلي (Local/Public) دون التأثير على الملفات الموجودة مسبقاً.') }}</small>
                    <div id="r2TestSkeleton" class="mt-2 p-3 bg-white border rounded d-none admin-r2-test-skeleton" aria-hidden="true">
                        <span class="skeleton skeleton-text w-50 mb-2"></span>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="skeleton skeleton-text-sm w-75"></span>
                            <span class="skeleton skeleton-badge"></span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="skeleton skeleton-text-sm w-75"></span>
                            <span class="skeleton skeleton-badge"></span>
                        </div>
                    </div>
                    <div id="r2TestResultBox" class="mt-2 d-none"></div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Cloudflare Account ID</label>
                        <input type="text" name="media_r2_account_id" class="form-control" dir="ltr" placeholder="e.g. 9f3c..." value="{{ old('media_r2_account_id', $settings['media_r2_account_id']) }}">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">R2 Access Key ID</label>
                        <input type="text" name="media_r2_access_key_id" class="form-control" dir="ltr" placeholder="Access Key ID" value="{{ old('media_r2_access_key_id', $settings['media_r2_access_key_id']) }}">
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">
                        R2 Secret Access Key
                        @if($hasSecretKey)
                            <span class="badge badge-success ms-1">{{ __('محفوظ ومشفر (:key)', ['key' => $maskedSecretKey]) }}</span>
                        @endif
                    </label>
                    <input type="password" name="media_r2_secret_access_key" class="form-control" dir="ltr" autocomplete="new-password" placeholder="{{ $hasSecretKey ? 'اتركه فارغاً للإبقاء على المفتاح المشفر الحالي' : 'أدخل Secret Access Key' }}">
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Public Bucket Name</label>
                        <input type="text" name="media_r2_public_bucket" class="form-control" dir="ltr" placeholder="myclinic-public" value="{{ old('media_r2_public_bucket', $settings['media_r2_public_bucket']) }}">
                        <small class="form-text text-muted">{{ __('للستوريز والفيديوهات وصور العيادات') }}</small>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Public CDN Custom URL</label>
                        <input type="url" name="media_r2_public_url" class="form-control" dir="ltr" placeholder="https://media.yourdomain.com" value="{{ old('media_r2_public_url', $settings['media_r2_public_url']) }}">
                        <small class="form-text text-muted">{{ __('دومين Cloudflare المربوط بالـ Public Bucket') }}</small>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Private Bucket Name</label>
                        <input type="text" name="media_r2_private_bucket" class="form-control" dir="ltr" placeholder="myclinic-private" value="{{ old('media_r2_private_bucket', $settings['media_r2_private_bucket']) }}">
                        <small class="form-text text-muted">{{ __('مغلق: للشات والروشتات والتحاليل فقط') }}</small>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Section 2: WhatsApp-style Ephemeral Chat Attachments -->
                <h4 class="text-primary mb-3"><i class="fa fa-comments"></i> {{ __('التخزين المؤقت لمرفقات الشات (نمط واتساب)') }}</h4>
                <div class="form-row">
                    <div class="form-group col-md-12">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="media_chat_ephemeral_enabled" value="0">
                            <input type="checkbox" class="custom-control-input" id="media_chat_ephemeral_enabled" name="media_chat_ephemeral_enabled" value="1" @checked(old('media_chat_ephemeral_enabled', $settings['media_chat_ephemeral_enabled'] ?? '1'))>
                            <label class="custom-control-label font-weight-bold" for="media_chat_ephemeral_enabled">
                                {{ __('تفعيل الحذف الفوري لمرفقات الشات بمجرد تحميلها على موبايل الطرف الآخر (ACK)') }}
                            </label>
                        </div>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">{{ __('مهلة الاحتفاظ في R2 قبل الحذف التلقائي (أيام)') }}</label>
                        <input type="number" min="1" max="90" name="media_chat_retention_days" class="form-control" value="{{ old('media_chat_retention_days', $settings['media_chat_retention_days']) }}">
                        <small class="form-text text-muted">{{ __('لو المستقبل مفتحش الشات خلال المدة دي، يُحذف المرفق تلقائياً.') }}</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">{{ __('صلاحية الرابط المؤقت Signed URL (بالدقائق)') }}</label>
                        <input type="number" min="1" max="120" name="media_signed_url_ttl_minutes" class="form-control" value="{{ old('media_signed_url_ttl_minutes', $settings['media_signed_url_ttl_minutes']) }}">
                    </div>
                </div>

                <hr class="my-4">

                <!-- Section 3: Smart Media Compression -->
                <h4 class="text-primary mb-3"><i class="fa fa-compress"></i> {{ __('ضغط الصور والفيديوهات والملفات') }}</h4>
                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="hidden" name="media_compress_images" value="0">
                        <input type="checkbox" class="custom-control-input" id="media_compress_images" name="media_compress_images" value="1" @checked(old('media_compress_images', $settings['media_compress_images'] ?? '1'))>
                        <label class="custom-control-label font-weight-bold" for="media_compress_images">
                            {{ __('تحويل وضغط الصور تلقائياً إلى صيغة WebP قبل التخزين') }}
                        </label>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">{{ __('جودة الصور العادية (%)') }}</label>
                        <input type="number" min="40" max="95" name="media_standard_image_quality" class="form-control" value="{{ old('media_standard_image_quality', $settings['media_standard_image_quality']) }}">
                        <small class="form-text text-muted">{{ __('الموصى به: 80%') }}</small>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">{{ __('أقصى مقاس للصور العادية (px)') }}</label>
                        <input type="number" min="400" max="3000" name="media_standard_image_max_px" class="form-control" value="{{ old('media_standard_image_max_px', $settings['media_standard_image_max_px']) }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">{{ __('أقصى مقاس للوجو والأفاتار (px)') }}</label>
                        <input type="number" min="128" max="1024" name="media_avatar_image_max_px" class="form-control" value="{{ old('media_avatar_image_max_px', $settings['media_avatar_image_max_px']) }}">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">{{ __('جودة الروشتات والتحاليل الطبية (%)') }}</label>
                        <input type="number" min="60" max="98" name="media_medical_image_quality" class="form-control" value="{{ old('media_medical_image_quality', $settings['media_medical_image_quality']) }}">
                        <small class="form-text text-muted">{{ __('دقة أعلى للحفاظ على وضوح الخط والأرقام (الموصى به: 88%)') }}</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">{{ __('أقصى مقاس للروشتات والتحاليل (px)') }}</label>
                        <input type="number" min="800" max="4000" name="media_medical_image_max_px" class="form-control" value="{{ old('media_medical_image_max_px', $settings['media_medical_image_max_px']) }}">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">{{ __('الحد الأقصى لحجم الفيديو (MB)') }}</label>
                        <input type="number" min="1" max="100" name="media_video_max_mb" class="form-control" value="{{ old('media_video_max_mb', $settings['media_video_max_mb']) }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">{{ __('الحد الأقصى لحجم ملف PDF (MB)') }}</label>
                        <input type="number" min="1" max="50" name="media_pdf_max_mb" class="form-control" value="{{ old('media_pdf_max_mb', $settings['media_pdf_max_mb']) }}">
                    </div>
                    <div class="form-group col-md-4 d-flex align-items-center pt-3">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="media_ffmpeg_enabled" value="0">
                            <input type="checkbox" class="custom-control-input" id="media_ffmpeg_enabled" name="media_ffmpeg_enabled" value="1" @checked(old('media_ffmpeg_enabled', $settings['media_ffmpeg_enabled'] ?? '0'))>
                            <label class="custom-control-label font-weight-bold" for="media_ffmpeg_enabled">{{ __('ضغط الفيديو بالخلفية (FFmpeg)') }}</label>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Section 4: Stories, Videos & Quota Thresholds -->
                <h4 class="text-primary mb-3"><i class="fa fa-clock-o"></i> {{ __('صلاحية الستوريز والفيديوهات وحد التنبيه') }}</h4>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label class="font-weight-bold">{{ __('صلاحية الستوري (ساعة)') }}</label>
                        <input type="number" min="1" max="168" name="media_story_expiration_hours" class="form-control" value="{{ old('media_story_expiration_hours', $settings['media_story_expiration_hours']) }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label class="font-weight-bold">{{ __('صلاحية فيديو العيادة (أيام)') }}</label>
                        <input type="number" min="1" max="90" name="media_video_expiration_days" class="form-control" value="{{ old('media_video_expiration_days', $settings['media_video_expiration_days']) }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label class="font-weight-bold">{{ __('سقف الباقة المجانية (GB)') }}</label>
                        <input type="number" step="0.5" min="1" max="1000" name="media_quota_limit_gb" class="form-control" value="{{ old('media_quota_limit_gb', $settings['media_quota_limit_gb']) }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label class="font-weight-bold">{{ __('نسبة التنبيه (%)') }}</label>
                        <input type="number" min="10" max="99" name="media_quota_alert_percent" class="form-control" value="{{ old('media_quota_alert_percent', $settings['media_quota_alert_percent']) }}">
                    </div>
                </div>

                <div class="tile-footer text-end">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        <i class="fa fa-save"></i> {{ __('حفظ كافة الإعدادات') }}
                    </button>
                </div>
            </form>
            @endadminRoute
        </div>
    </div>

    <!-- Right Column: Manual Cleanup & R2 Lifecycle Tips -->
    <div class="col-lg-4">
        <div class="tile">
            <h3 class="tile-title border-bottom pb-2"><i class="fa fa-trash text-danger"></i> {{ __('التنظيف الفوري للمساحة') }}</h3>
            <p class="text-muted small">{{ __('تشغيل مهام حذف الملفات المنتهية الصلاحية فوراً لتحرير المساحة في Cloudflare R2.') }}</p>

            @adminRoute('admin.storage.cleanup')
            <form action="{{ route('admin.storage.cleanup') }}" method="POST" class="mb-2" data-submit-once data-on-submit="return confirm('هل تريد تشغيل تنظيف الملفات المنتهية؟');">
                @csrf
                <input type="hidden" name="scope" value="chat">
                <button type="submit" class="btn btn-outline-warning btn-block text-dark font-weight-bold">
                    <i class="fa fa-comments-o"></i> {{ __('تنظيف مرفقات الشات المنتهية الآن') }}
                </button>
            </form>

            <form action="{{ route('admin.storage.cleanup') }}" method="POST" class="mb-2" data-submit-once data-on-submit="return confirm('هل تريد تشغيل تنظيف الملفات المنتهية؟');">
                @csrf
                <input type="hidden" name="scope" value="stories">
                <button type="submit" class="btn btn-outline-info btn-block font-weight-bold">
                    <i class="fa fa-history"></i> {{ __('تنظيف الستوريز المنتهية الآن') }}
                </button>
            </form>

            <form action="{{ route('admin.storage.cleanup') }}" method="POST" class="mb-3" data-submit-once data-on-submit="return confirm('هل تريد تشغيل تنظيف الملفات المنتهية؟');">
                @csrf
                <input type="hidden" name="scope" value="videos">
                <button type="submit" class="btn btn-outline-secondary btn-block font-weight-bold">
                    <i class="fa fa-video-camera"></i> {{ __('تنظيف فيديوهات العيادات المنتهية الآن') }}
                </button>
            </form>

            <form action="{{ route('admin.storage.cleanup') }}" method="POST" data-submit-once data-on-submit="return confirm('هل تريد تشغيل التنظيف الشامل للملفات المنتهية؟');">
                @csrf
                <input type="hidden" name="scope" value="all">
                <button type="submit" class="btn btn-danger btn-block font-weight-bold">
                    <i class="fa fa-broom"></i> {{ __('تشغيل التنظيف الشامل للكل الآن') }}
                </button>
            </form>
            @endadminRoute
        </div>

        <div class="tile">
            <h3 class="tile-title border-bottom pb-2"><i class="fa fa-shield text-success"></i> {{ __('قواعد أمان الباقة المجانية') }}</h3>
            <ul class="list-unstyled small text-muted mb-0" style="line-height: 1.9;">
                <li><i class="fa fa-check text-success"></i> <strong>{{ __('الـ Private Bucket:') }}</strong> {{ __('مغلق تماماً، ولا يُفتح أي تحليل أو روشتة أو مرفق شات إلا بعد التحقق من الصلاحية.') }}</li>
                <li><i class="fa fa-check text-success"></i> <strong>{{ __('مرفقات الشات:') }}</strong> {{ __('تُحذف فور تأكيد التحميل على هاتف المستقبل، مع حفظ نسخة محلية في جهازه.') }}</li>
                <li><i class="fa fa-check text-success"></i> <strong>{{ __('الروشتات من الشات:') }}</strong> {{ __('يمكن للطبيب حفظ أي مرفق شات في السجل الطبي ليُنقل إلى التخزين الدائم.') }}</li>
                <li><i class="fa fa-info-circle text-info"></i> <strong>{{ __('توصية Cloudflare Lifecycle:') }}</strong> {{ __('يفضل إضافة قاعدة في لوحة Cloudflare R2 تحذف مجلد') }} <code>chat/temp/</code> {{ __('تلقائياً بعد 14 يوماً كطبقة حماية ثانية.') }}</li>
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    const testBtn = document.getElementById('btnTestR2Connection');
    const resultBox = document.getElementById('r2TestResultBox');
    const skeletonBox = document.getElementById('r2TestSkeleton');
    if (!testBtn || !resultBox) return;

    testBtn.addEventListener('click', async function () {
        testBtn.disabled = true;
        const originalHtml = testBtn.innerHTML;
        testBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> ' + @json(__('جاري الاختبار...'));
        resultBox.className = 'mt-2 d-none';
        resultBox.textContent = '';
        if (skeletonBox) {
            skeletonBox.classList.remove('d-none');
        }

        try {
            const response = await fetch('{{ route('admin.storage.test') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            const data = await response.json().catch(() => ({}));
            if (skeletonBox) {
                skeletonBox.classList.add('d-none');
            }
            resultBox.className = 'mt-2 alert mb-0 ' + (response.ok && data.success ? 'alert-success' : 'alert-danger');
            resultBox.textContent = '';

            const title = document.createElement('strong');
            title.textContent = data.message || @json(__('تعذر إتمام الاختبار'));
            resultBox.appendChild(title);

            if (data.buckets && typeof data.buckets === 'object') {
                const list = document.createElement('ul');
                list.className = 'mb-0 mt-1 ps-3 small';
                for (const [disk, info] of Object.entries(data.buckets)) {
                    const item = document.createElement('li');
                    const code = document.createElement('code');
                    code.textContent = String(disk);
                    item.appendChild(code);
                    const bucketLabel = (info && info.bucket) ? String(info.bucket) : '-';
                    const msgLabel = (info && info.message) ? String(info.message) : '';
                    item.appendChild(document.createTextNode(` (${bucketLabel}): ${msgLabel}`));
                    list.appendChild(item);
                }
                resultBox.appendChild(list);
            }
        } catch (err) {
            if (skeletonBox) {
                skeletonBox.classList.add('d-none');
            }
            resultBox.className = 'mt-2 alert alert-danger mb-0';
            resultBox.textContent = @json(__('حدث خطأ أثناء الاتصال بالخادم.'));
        } finally {
            testBtn.disabled = false;
            testBtn.innerHTML = originalHtml;
        }
    });
});
</script>
@endpush

@php
    $isAr = app()->getLocale() === 'ar';
    $hasImage = $hasImage ?? false;
    $hasIcon = $hasIcon ?? false;
    $hasSubtitle = $hasSubtitle ?? false;
    $hasDescription = $hasDescription ?? true;
    $hasLink = $hasLink ?? false;
    $modalId = 'addItemModal_' . $sectionKey;
@endphp

<div class="tile mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">{{ $sectionTitle }}</h4>
            @if(!empty($sectionHint))
                <small class="text-muted">{{ $sectionHint }}</small>
            @endif
        </div>
        @adminRoute('admin.landing-page.items.store')
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#{{ $modalId }}">
                <i class="fa fa-plus-circle"></i> {{ $isAr ? 'إضافة عنصر جديد' : 'Add New Item' }}
            </button>
        @endadminRoute
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="thead-light">
                <tr>
                    <th style="width: 60px;">#</th>
                    @if($hasImage)
                        <th style="width: 140px;">{{ $isAr ? 'المعاينة (فاتح / داكن)' : 'Preview (Light / Dark)' }}</th>
                    @endif
                    @if($hasIcon)
                        <th style="width: 70px;">{{ $isAr ? 'الأيقونة' : 'Icon' }}</th>
                    @endif
                    <th>{{ $isAr ? 'العنوان (عربي / إنجليزي)' : 'Title (AR / EN)' }}</th>
                    @if($hasDescription)
                        <th>{{ $isAr ? 'الوصف' : 'Description' }}</th>
                    @endif
                    <th style="width: 90px;">{{ $isAr ? 'الحالة' : 'Status' }}</th>
                    <th style="width: 160px;">{{ $isAr ? 'إجراءات' : 'Actions' }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sectionItems as $item)
                    <tr>
                        <td><span class="badge badge-secondary">{{ $item->sort_order }}</span></td>
                        @if($hasImage)
                            <td>
                                <div class="d-flex gap-1 align-items-center">
                                    @if($item->image_path)
                                        <img src="{{ asset($item->image_path) }}" alt="Light" style="height: 54px; width: 32px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;">
                                    @endif
                                    @if($item->image_path_dark)
                                        <img src="{{ asset($item->image_path_dark) }}" alt="Dark" style="height: 54px; width: 32px; object-fit: cover; border-radius: 6px; border: 1px solid #1e293b;">
                                    @endif
                                </div>
                            </td>
                        @endif
                        @if($hasIcon)
                            <td class="text-center">
                                @if($item->icon)
                                    <span class="material-symbols-outlined text-primary" style="font-size: 24px;">{{ $item->icon }}</span>
                                    <div class="small text-muted" dir="ltr">{{ $item->icon }}</div>
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                        <td>
                            <div class="font-weight-bold">{{ $item->title_ar ?: '—' }}</div>
                            <div class="small text-muted" dir="ltr">{{ $item->title_en ?: '—' }}</div>
                            @if($hasSubtitle && ($item->subtitle_ar || $item->subtitle_en))
                                <div class="small text-info mt-1">{{ $item->subtitle_ar }} / {{ $item->subtitle_en }}</div>
                            @endif
                            @if($hasLink && $item->link_url)
                                <div class="small text-primary mt-1" dir="ltr">{{ $item->link_url }}</div>
                            @endif
                        </td>
                        @if($hasDescription)
                            <td>
                                <div class="small">{{ \Illuminate\Support\Str::limit($item->description_ar, 90) }}</div>
                                <div class="small text-muted" dir="ltr">{{ \Illuminate\Support\Str::limit($item->description_en, 90) }}</div>
                            </td>
                        @endif
                        <td>
                            @if($item->is_active)
                                <span class="badge badge-success">{{ $isAr ? 'مفعل' : 'Active' }}</span>
                            @else
                                <span class="badge badge-secondary">{{ $isAr ? 'مخفي' : 'Hidden' }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editItemModal_{{ $item->id }}">
                                    <i class="fa fa-edit"></i>
                                </button>
                                @adminRoute('admin.landing-page.items.toggle')
                                    <form method="POST" action="{{ route('admin.landing-page.items.toggle', $item) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="_tab" value="{{ $tabKey }}">
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="{{ $isAr ? 'تبديل الحالة' : 'Toggle' }}">
                                            <i class="fa {{ $item->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                        </button>
                                    </form>
                                @endadminRoute
                                @adminRoute('admin.landing-page.items.destroy')
                                    <form method="POST" action="{{ route('admin.landing-page.items.destroy', $item) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) ($isAr ? 'هل أنت متأكد من حذف هذا العنصر؟' : 'Delete this item?')) }})">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_tab" value="{{ $tabKey }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>
                                @endadminRoute
                            </div>
                        </td>
                    </tr>

                    {{-- Edit Modal --}}
                    <div class="modal fade" id="editItemModal_{{ $item->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <form method="POST" action="{{ route('admin.landing-page.items.update', $item) }}" enctype="multipart/form-data" class="modal-content">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_tab" value="{{ $tabKey }}">
                                <div class="modal-header">
                                    <h5 class="modal-title">{{ $isAr ? 'تعديل العنصر' : 'Edit Item' }}</h5>
                                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6 form-group">
                                            <label>{{ $isAr ? 'العنوان (عربي)' : 'Title (Arabic)' }}</label>
                                            <input type="text" name="title_ar" class="form-control" value="{{ $item->title_ar }}">
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label>{{ $isAr ? 'العنوان (إنجليزي)' : 'Title (English)' }}</label>
                                            <input type="text" name="title_en" class="form-control" dir="ltr" value="{{ $item->title_en }}">
                                        </div>
                                        @if($hasSubtitle)
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'العنوان الفرعي (عربي)' : 'Subtitle (Arabic)' }}</label>
                                                <input type="text" name="subtitle_ar" class="form-control" value="{{ $item->subtitle_ar }}">
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'العنوان الفرعي (إنجليزي)' : 'Subtitle (English)' }}</label>
                                                <input type="text" name="subtitle_en" class="form-control" dir="ltr" value="{{ $item->subtitle_en }}">
                                            </div>
                                        @endif
                                        @if($hasDescription)
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'الوصف (عربي)' : 'Description (Arabic)' }}</label>
                                                <textarea name="description_ar" rows="3" class="form-control">{{ $item->description_ar }}</textarea>
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'الوصف (إنجليزي)' : 'Description (English)' }}</label>
                                                <textarea name="description_en" rows="3" class="form-control" dir="ltr">{{ $item->description_en }}</textarea>
                                            </div>
                                        @endif
                                        @if($hasIcon)
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'أيقونة Material Symbol' : 'Material Symbol Icon' }}</label>
                                                <input type="text" name="icon" class="form-control" dir="ltr" value="{{ $item->icon }}" placeholder="e.g. calendar_month">
                                            </div>
                                        @endif
                                        @if($hasLink)
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'الرابط (URL)' : 'Link URL' }}</label>
                                                <input type="text" name="link_url" class="form-control" dir="ltr" value="{{ $item->link_url }}">
                                            </div>
                                        @endif
                                        @if($hasImage)
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'صورة الوضع النهاري (Light)' : 'Light Mode Image' }}</label>
                                                <input type="file" name="image_file" class="form-control-file" accept="image/*">
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label>{{ $isAr ? 'صورة الوضع الليلي (Dark)' : 'Dark Mode Image' }}</label>
                                                <input type="file" name="image_file_dark" class="form-control-file" accept="image/*">
                                            </div>
                                        @endif
                                        <div class="col-md-4 form-group">
                                            <label>{{ $isAr ? 'الترتيب' : 'Sort Order' }}</label>
                                            <input type="number" name="sort_order" class="form-control" value="{{ $item->sort_order }}" min="0">
                                        </div>
                                        <div class="col-md-4 form-group d-flex align-items-end">
                                            <div class="custom-control custom-switch">
                                                <input type="hidden" name="is_active" value="0">
                                                <input type="checkbox" class="custom-control-input" id="editActive_{{ $item->id }}" name="is_active" value="1" @checked($item->is_active)>
                                                <label class="custom-control-label" for="editActive_{{ $item->id }}">{{ $isAr ? 'مفعل' : 'Active' }}</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ $isAr ? 'إلغاء' : 'Cancel' }}</button>
                                    <button type="submit" class="btn btn-primary">{{ $isAr ? 'حفظ التغييرات' : 'Save Changes' }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">{{ $isAr ? 'لا توجد عناصر بعد.' : 'No items yet.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Add Modal --}}
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route('admin.landing-page.items.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="section" value="{{ $sectionKey }}">
            <input type="hidden" name="_tab" value="{{ $tabKey }}">
            <div class="modal-header">
                <h5 class="modal-title">{{ $isAr ? 'إضافة عنصر جديد:' : 'Add New Item:' }} {{ $sectionTitle }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'العنوان (عربي)' : 'Title (Arabic)' }}</label>
                        <input type="text" name="title_ar" class="form-control">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'العنوان (إنجليزي)' : 'Title (English)' }}</label>
                        <input type="text" name="title_en" class="form-control" dir="ltr">
                    </div>
                    @if($hasSubtitle)
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'العنوان الفرعي (عربي)' : 'Subtitle (Arabic)' }}</label>
                            <input type="text" name="subtitle_ar" class="form-control">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'العنوان الفرعي (إنجليزي)' : 'Subtitle (English)' }}</label>
                            <input type="text" name="subtitle_en" class="form-control" dir="ltr">
                        </div>
                    @endif
                    @if($hasDescription)
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'الوصف (عربي)' : 'Description (Arabic)' }}</label>
                            <textarea name="description_ar" rows="3" class="form-control"></textarea>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'الوصف (إنجليزي)' : 'Description (English)' }}</label>
                            <textarea name="description_en" rows="3" class="form-control" dir="ltr"></textarea>
                        </div>
                    @endif
                    @if($hasIcon)
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'أيقونة Material Symbol' : 'Material Symbol Icon' }}</label>
                            <input type="text" name="icon" class="form-control" dir="ltr" placeholder="e.g. verified">
                        </div>
                    @endif
                    @if($hasLink)
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'الرابط (URL)' : 'Link URL' }}</label>
                            <input type="text" name="link_url" class="form-control" dir="ltr">
                        </div>
                    @endif
                    @if($hasImage)
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'صورة الوضع النهاري (Light)' : 'Light Mode Image' }}</label>
                            <input type="file" name="image_file" class="form-control-file" accept="image/*">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ $isAr ? 'صورة الوضع الليلي (Dark)' : 'Dark Mode Image' }}</label>
                            <input type="file" name="image_file_dark" class="form-control-file" accept="image/*">
                        </div>
                    @endif
                    <div class="col-md-4 form-group">
                        <label>{{ $isAr ? 'الترتيب' : 'Sort Order' }}</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ $sectionItems->count() + 1 }}" min="0">
                    </div>
                    <div class="col-md-4 form-group d-flex align-items-end">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" id="addActive_{{ $sectionKey }}" name="is_active" value="1" checked>
                            <label class="custom-control-label" for="addActive_{{ $sectionKey }}">{{ $isAr ? 'مفعل' : 'Active' }}</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ $isAr ? 'إلغاء' : 'Cancel' }}</button>
                <button type="submit" class="btn btn-primary">{{ $isAr ? 'إضافة' : 'Add Item' }}</button>
            </div>
        </form>
    </div>
</div>

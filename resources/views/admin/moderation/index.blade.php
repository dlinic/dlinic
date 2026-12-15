@extends('layouts.admin.app')

@section('title', __('admin.moderation.title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-shield"></i> {{ __('admin.moderation.header') }}</h1>
            <p>{{ __('admin.moderation.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.moderation.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.moderation.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4" data-admin-kpi-grid>
        <div class="col-md-6 col-lg-4 mb-3 mb-lg-0">
            <div class="widget-small primary coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-video-camera fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.moderation.medical_videos') }}</h4>
                    <p><b>{{ number_format($stats['total_videos']) }}</b> ({{ __('admin.moderation.banned_label') }} <span class="text-danger">{{ $stats['banned_videos'] }}</span>)</p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-6 col-lg-4 mb-3 mb-lg-0">
            <div class="widget-small info coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-play-circle fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.moderation.stories_24h') }}</h4>
                    <p><b>{{ number_format($stats['total_stories']) }}</b> ({{ __('admin.moderation.banned_label') }} <span class="text-danger">{{ $stats['banned_stories'] }}</span>)</p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-question-circle fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.moderation.qa_consultations') }}</h4>
                    <p><b>{{ number_format($stats['total_qa']) }}</b> ({{ __('admin.moderation.pending_rejected_label') }} <span class="text-danger">{{ $stats['banned_qa'] }}</span>)</p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <ul class="nav nav-tabs user-tabs">
                    <li class="nav-item">
                        @adminRoute('admin.moderation.index')<a class="nav-link {{ $tab === 'videos' ? 'active' : '' }}" href="{{ route('admin.moderation.index', ['tab' => 'videos']) }}">
                            <i class="fa fa-video-camera"></i> {{ __('admin.moderation.tab_videos', ['count' => $stats['total_videos']]) }}
                        </a>@endadminRoute
                    </li>
                    <li class="nav-item">
                        @adminRoute('admin.moderation.index')<a class="nav-link {{ $tab === 'stories' ? 'active' : '' }}" href="{{ route('admin.moderation.index', ['tab' => 'stories']) }}">
                            <i class="fa fa-history"></i> {{ __('admin.moderation.tab_stories', ['count' => $stats['total_stories']]) }}
                        </a>@endadminRoute
                    </li>
                    <li class="nav-item">
                        @adminRoute('admin.moderation.index')<a class="nav-link {{ $tab === 'qa' ? 'active' : '' }}" href="{{ route('admin.moderation.index', ['tab' => 'qa']) }}">
                            <i class="fa fa-comments"></i> {{ __('admin.moderation.tab_qa', ['count' => $stats['total_qa']]) }}
                        </a>@endadminRoute
                    </li>
                </ul>

                <div class="tile-body pt-4">
                    <!-- Filters -->
                    @adminRoute('admin.moderation.index')<form method="GET" action="{{ route('admin.moderation.index') }}" class="mb-4">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <input type="text" name="search" class="form-control" placeholder="{{ __('admin.moderation.search_placeholder') }}" value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="status" class="form-control">
                                    <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>{{ __('admin.moderation.all_statuses') }}</option>
                                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>{{ __('admin.moderation.approved_only') }}</option>
                                    <option value="banned" {{ request('status') === 'banned' ? 'selected' : '' }}>{{ __('admin.moderation.banned_only') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="clinic_id" class="form-control">
                                    <option value="">{{ __('admin.moderation.all_clinics') }}</option>
                                    @foreach($clinics as $clinic)
                                        <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>
                                            {{ $clinic->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> {{ __('admin.moderation.filter_btn') }}</button>
                            </div>
                        </div>
                    </form>@endadminRoute

                    <!-- Tab 1: Videos -->
                    @if($tab === 'videos')
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('admin.moderation.col_video_title') }}</th>
                                        <th>{{ __('admin.moderation.col_clinic_branch') }}</th>
                                        <th>{{ __('admin.moderation.col_duration') }}</th>
                                        <th>{{ __('admin.moderation.col_engagement') }}</th>
                                        <th>{{ __('admin.moderation.col_mod_status') }}</th>
                                        <th>{{ __('admin.moderation.col_uploaded_at') }}</th>
                                        <th style="width: 220px;">{{ __('admin.moderation.col_actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $video)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <strong>{{ $video->title ?? __('admin.moderation.untitled') }}</strong>
                                                @if($video->description)
                                                    <p class="small text-muted mb-1">{{ Str::limit($video->description, 50) }}</p>
                                                @endif
                                                @php $videoUrl = $video->video_url; @endphp
                                                @if($videoUrl)
                                                    <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer" class="badge badge-primary">
                                                        <i class="fa fa-play"></i> {{ __('admin.moderation.play_video') }}
                                                    </a>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{ $video->clinic?->name ?? __('admin.moderation.unspecified_clinic') }}</span>
                                                @if($video->branch)
                                                    <span class="d-block small text-muted">{{ __('admin.moderation.branch_prefix', ['name' => $video->branch->name]) }}</span>
                                                @endif
                                            </td>
                                            <td>{{ __('admin.moderation.seconds_unit', ['count' => $video->duration_seconds ?? 0]) }}</td>
                                            <td>
                                                <span class="small d-block"><i class="fa fa-eye text-primary"></i> {{ __('admin.moderation.views_count', ['count' => $video->views_count]) }}</span>
                                                <span class="small d-block"><i class="fa fa-heart text-danger"></i> {{ __('admin.moderation.likes_count', ['count' => $video->likes_count]) }}</span>
                                            </td>
                                            <td>
                                                @if($video->moderation_status === 'banned')
                                                    <span class="badge badge-danger">{{ __('admin.moderation.banned_hidden') }}</span>
                                                    @if($video->moderation_reason)
                                                        <span class="d-block small text-danger mt-1">{{ __('admin.moderation.reason_prefix', ['reason' => $video->moderation_reason]) }}</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-success">{{ __('admin.moderation.approved_active') }}</span>
                                                @endif
                                            </td>
                                            <td dir="ltr" class="text-right">{{ $video->uploaded_at?->format('Y-m-d') }}</td>
                                            <td>
                                                @if($video->moderation_status === 'banned')
                                                    @can('admin.moderation.approve')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'video', 'id' => $video->id]) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="clinic_id" value="{{ $video->clinic_id }}">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success" title="{{ __('admin.moderation.approve_unban_tooltip') }}">
                                                            <i class="fa fa-check"></i> {{ __('admin.moderation.approve_btn') }}
                                                        </button>
                                                    </form>@endcan
                                                @else
                                                    @can('admin.moderation.ban')<button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#banModal-video-{{ $video->clinic_id }}-{{ $video->id }}" title="{{ __('admin.moderation.ban_video_tooltip') }}">
                                                        <i class="fa fa-ban"></i> {{ __('admin.moderation.ban_btn') }}
                                                    </button>@endcan

                                                    <!-- Ban Modal -->
                                                    <div class="modal fade" id="banModal-video-{{ $video->clinic_id }}-{{ $video->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                        <div class="modal-dialog" role="document">
                                                            @can('admin.moderation.ban')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'video', 'id' => $video->id]) }}">
                                                                @csrf
                                                                <input type="hidden" name="clinic_id" value="{{ $video->clinic_id }}">
                                                                <input type="hidden" name="action" value="ban">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title"><i class="fa fa-ban text-danger"></i> {{ __('admin.moderation.ban_video_modal_title') }}</h5>
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <p>{!! __('admin.moderation.ban_video_confirm_text', ['title' => e($video->title)]) !!}</p>
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold">{{ __('admin.moderation.ban_reason_documented') }}</label>
                                                                            <textarea name="reason" class="form-control" rows="3" placeholder="{{ __('admin.moderation.ban_video_placeholder') }}"></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('admin.moderation.cancel') }}</button>
                                                                        <button type="submit" class="btn btn-danger">{{ __('admin.moderation.confirm_ban') }}</button>
                                                                    </div>
                                                                </div>
                                                            </form>@endcan
                                                        </div>
                                                    </div>
                                                @endif

                                                @can('admin.moderation.delete')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'video', 'id' => $video->id]) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('admin.moderation.delete_video_confirm'))) }});">
                                                    @csrf
                                                    <input type="hidden" name="clinic_id" value="{{ $video->clinic_id }}">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin.moderation.delete_forever_tooltip') }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>@endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">{{ __('admin.moderation.no_videos') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <x-admin.table-skeleton :rows="6" :cols="8" />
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
                                        <th>{{ __('admin.moderation.col_story_title') }}</th>
                                        <th>{{ __('admin.moderation.col_clinic_branch') }}</th>
                                        <th>{{ __('admin.moderation.col_views_likes') }}</th>
                                        <th>{{ __('admin.moderation.col_remaining_time') }}</th>
                                        <th>{{ __('admin.moderation.col_mod_status') }}</th>
                                        <th>{{ __('admin.moderation.col_published_at') }}</th>
                                        <th style="width: 220px;">{{ __('admin.moderation.col_actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $story)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <strong>{{ $story->title ?? __('admin.moderation.default_story_title') }}</strong>
                                                @php $storyVideoUrl = $story->video_url; @endphp
                                                @if($storyVideoUrl)
                                                    <a href="{{ $storyVideoUrl }}" target="_blank" rel="noopener noreferrer" class="badge badge-info d-block mt-1">
                                                        <i class="fa fa-play"></i> {{ __('admin.moderation.preview_story') }}
                                                    </a>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{ $story->clinic?->name ?? __('admin.moderation.unspecified_clinic') }}</span>
                                            </td>
                                            <td>
                                                <span class="small d-block"><i class="fa fa-eye text-primary"></i> {{ $story->views_count }}</span>
                                                <span class="small d-block"><i class="fa fa-heart text-danger"></i> {{ $story->likes_count }}</span>
                                            </td>
                                            <td>
                                                @if($story->is_expired)
                                                    <span class="badge badge-secondary">{{ __('admin.moderation.expired_24h') }}</span>
                                                @else
                                                    <span class="badge badge-warning">{{ __('admin.moderation.remaining_hours', ['hours' => $story->remaining_hours]) }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($story->moderation_status === 'banned')
                                                    <span class="badge badge-danger">{{ __('admin.moderation.banned_hidden') }}</span>
                                                    @if($story->moderation_reason)
                                                        <span class="d-block small text-danger mt-1">{{ __('admin.moderation.reason_prefix', ['reason' => $story->moderation_reason]) }}</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-success">{{ __('admin.moderation.approved_active') }}</span>
                                                @endif
                                            </td>
                                            <td dir="ltr" class="text-right">{{ $story->uploaded_at?->format('Y-m-d H:i') }}</td>
                                            <td>
                                                @if($story->moderation_status === 'banned')
                                                    @can('admin.moderation.approve')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'story', 'id' => $story->id]) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="clinic_id" value="{{ $story->clinic_id }}">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="fa fa-check"></i> {{ __('admin.moderation.approve_btn') }}
                                                        </button>
                                                    </form>@endcan
                                                @else
                                                    @can('admin.moderation.ban')<button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#banModal-story-{{ $story->clinic_id }}-{{ $story->id }}">
                                                        <i class="fa fa-ban"></i> {{ __('admin.moderation.ban_btn') }}
                                                    </button>@endcan

                                                    <div class="modal fade" id="banModal-story-{{ $story->clinic_id }}-{{ $story->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                        <div class="modal-dialog" role="document">
                                                            @can('admin.moderation.ban')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'story', 'id' => $story->id]) }}">
                                                                @csrf
                                                                <input type="hidden" name="clinic_id" value="{{ $story->clinic_id }}">
                                                                <input type="hidden" name="action" value="ban">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">{{ __('admin.moderation.ban_story_modal_title') }}</h5>
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <p>{{ __('admin.moderation.ban_story_confirm_text') }}</p>
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold">{{ __('admin.moderation.ban_reason_label') }}</label>
                                                                            <textarea name="reason" class="form-control" rows="3" placeholder="{{ __('admin.moderation.ban_story_placeholder') }}"></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('admin.moderation.cancel') }}</button>
                                                                        <button type="submit" class="btn btn-danger">{{ __('admin.moderation.confirm_ban') }}</button>
                                                                    </div>
                                                                </div>
                                                            </form>@endcan
                                                        </div>
                                                    </div>
                                                @endif

                                                @can('admin.moderation.delete')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'story', 'id' => $story->id]) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('admin.moderation.delete_story_confirm'))) }});">
                                                    @csrf
                                                    <input type="hidden" name="clinic_id" value="{{ $story->clinic_id }}">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin.moderation.delete_tooltip') }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>@endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">{{ __('admin.moderation.no_stories') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <x-admin.table-skeleton :rows="6" :cols="8" />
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
                                        <th>{{ __('admin.moderation.col_patient_question') }}</th>
                                        <th>{{ __('admin.moderation.col_doctor_answer') }}</th>
                                        <th>{{ __('admin.moderation.col_clinic_category') }}</th>
                                        <th>{{ __('admin.moderation.col_publish_status') }}</th>
                                        <th>{{ __('admin.moderation.col_submitted_at') }}</th>
                                        <th style="width: 220px;">{{ __('admin.moderation.col_actions') }}</th>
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
                                                    <span class="badge badge-secondary">{{ __('admin.moderation.awaiting_doctor_answer') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{ $qa->clinic?->name ?? __('admin.moderation.general_scope') }}</span>
                                                @if($qa->category)
                                                    <span class="d-block small text-muted">{{ __('admin.moderation.category_prefix', ['name' => $qa->category->name]) }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($qa->is_published)
                                                    <span class="badge badge-success">{{ __('admin.moderation.published_public') }}</span>
                                                @elseif($qa->status === 'rejected')
                                                    <span class="badge badge-danger">{{ __('admin.moderation.rejected_banned') }}</span>
                                                    @if($qa->moderation_reason)
                                                        <span class="d-block small text-danger mt-1">{{ __('admin.moderation.reason_prefix', ['reason' => $qa->moderation_reason]) }}</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-warning">{{ __('admin.moderation.pending_review') }}</span>
                                                @endif
                                            </td>
                                            <td dir="ltr" class="text-right">{{ $qa->created_at?->format('Y-m-d') }}</td>
                                            <td>
                                                @if(!$qa->is_published)
                                                    @can('admin.moderation.approve')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'qa', 'id' => $qa->id]) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="clinic_id" value="{{ $qa->clinic_id }}">
                                                        <input type="hidden" name="moderation_source" value="{{ $qa->moderation_source ?? '' }}">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success" title="{{ __('admin.moderation.approve_publish_tooltip') }}">
                                                            <i class="fa fa-check"></i> {{ __('admin.moderation.approve_publish_btn') }}
                                                        </button>
                                                    </form>@endcan
                                                @else
                                                    @can('admin.moderation.ban')<button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#banModal-qa-{{ $qa->clinic_id }}-{{ $qa->id }}" title="{{ __('admin.moderation.ban_unpublish_tooltip') }}">
                                                        <i class="fa fa-ban"></i> {{ __('admin.moderation.ban_btn') }}
                                                    </button>@endcan

                                                    <div class="modal fade" id="banModal-qa-{{ $qa->clinic_id }}-{{ $qa->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                        <div class="modal-dialog" role="document">
                                                            @can('admin.moderation.ban')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'qa', 'id' => $qa->id]) }}">
                                                                @csrf
                                                                <input type="hidden" name="clinic_id" value="{{ $qa->clinic_id }}">
                                                                <input type="hidden" name="moderation_source" value="{{ $qa->moderation_source ?? '' }}">
                                                                <input type="hidden" name="action" value="ban">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">{{ __('admin.moderation.ban_qa_modal_title') }}</h5>
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <p>{{ __('admin.moderation.ban_qa_confirm_text') }}</p>
                                                                        <div class="form-group">
                                                                            <label class="font-weight-bold">{{ __('admin.moderation.ban_reason_label') }}</label>
                                                                            <textarea name="reason" class="form-control" rows="3" placeholder="{{ __('admin.moderation.ban_qa_placeholder') }}"></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('admin.moderation.cancel') }}</button>
                                                                        <button type="submit" class="btn btn-danger">{{ __('admin.moderation.confirm_ban') }}</button>
                                                                    </div>
                                                                </div>
                                                            </form>@endcan
                                                        </div>
                                                    </div>
                                                @endif

                                                @can('admin.moderation.delete')<form method="POST" action="{{ route('admin.moderation.update-status', ['type' => 'qa', 'id' => $qa->id]) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('admin.moderation.delete_qa_confirm'))) }});">
                                                    @csrf
                                                    <input type="hidden" name="clinic_id" value="{{ $qa->clinic_id }}">
                                                    <input type="hidden" name="moderation_source" value="{{ $qa->moderation_source ?? '' }}">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin.moderation.delete_tooltip') }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>@endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">{{ __('admin.moderation.no_qa') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <x-admin.table-skeleton :rows="6" :cols="7" />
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

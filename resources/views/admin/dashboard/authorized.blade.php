@extends('layouts.admin.app')
@section('title', __('dashboard.authorized_title'))
@section('content')
<div class="app-title"><h1>{{ __('dashboard.authorized_title') }}</h1></div>
<div class="row" data-admin-kpi-grid>
    @forelse($cards as $card)
        <div class="col-md-4 mb-4"><div class="tile mb-0 h-100" data-admin-kpi-real>
            <h2 class="h5">{{ $card['label'] }}</h2>
            <p class="h2">{{ number_format($card['count']) }}</p>
            <a href="{{ route($card['route']) }}" data-admin-skeleton-trigger>{{ __('dashboard.view_details') }}</a>
        </div><x-admin.kpi-skeleton-card variant="compact" /></div>
    @empty
        <div class="col-12"><div class="tile">{{ __('dashboard.select_section_from_sidebar') }}</div></div>
    @endforelse
</div>
@endsection

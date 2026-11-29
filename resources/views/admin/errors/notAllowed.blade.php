@extends('layouts.admin.app')
@section('title')
    {{ __('errors.title') }}
@endsection
@section('content')
    <div class="page-error tile">
        <h1><span class="material-symbols-outlined text-danger mr-2 ml-2" style="font-size: 32px;">error</span> {{ __('errors.not_allowed') }} </h1>
        <p>{{ __('errors.check_permissions') }}</p>
        <p>@adminRoute('admin.dashboard')<a class="btn btn-primary" href="{{route('admin.dashboard')}}">{{ __('errors.go_back') }}</a>@endadminRoute</p>
    </div>
@endsection

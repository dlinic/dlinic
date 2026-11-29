@extends('layouts.admin.app')
@section('title', __('admin.access.title'))
@section('content')
<div class="tile">
    <h1>{{ __('admin.access.welcome', ['name' => auth('web')->user()->name]) }}</h1>
    @if(auth('web')->user()->roles->isEmpty())
        <p>{{ __('admin.access.no_roles') }}</p>
    @else
        <p>{{ __('admin.access.open_from_sidebar') }}</p>
    @endif
    <a class="btn btn-primary" href="{{ route('admin.profile.edit') }}">{{ __('admin.access.profile_security_btn') }}</a>
</div>
@endsection

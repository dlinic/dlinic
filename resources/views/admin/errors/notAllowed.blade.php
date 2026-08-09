@extends('layouts.admin.app')
@section('title')
    {{ __('errors.title') }}
@endsection
@section('content')
    <main class="app-content">
        <div class="page-error tile">
            <h1><i class="fa fa-exclamation-circle"></i> {{ __('errors.not_allowed') }} </h1>
            <p>{{ __('errors.check_permissions') }}</p>
            <p><a class="btn btn-primary" href="{{route('admin.dashboard')}}">{{ __('errors.go_back') }}</a></p>
        </div>
    </main>
@endsection

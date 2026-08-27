@extends('layouts.admin.app')

@section('title')
{{ __('specialties.show_details') }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-stethoscope"></i> {{ __('specialties.specialties') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.specialties.index') }}">{{ __('specialties.specialties') }}</a></li>
            <li class="breadcrumb-item active"><a href="{{ route('admin.specialties.show', $specialty) }}">{{ __('specialties.show_details') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="tile-title mb-0">{{ __('specialties.show_details') }}</h3>
                    <div>
                        <a href="{{ route('admin.specialties.edit', $specialty) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i> {{ __('specialties.edit') }}</a>
                        <a href="{{ route('admin.specialties.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> {{ __('specialties.cancel') }}</a>
                    </div>
                </div>

                <div class="tile-body">
                    <table class="table table-bordered table-striped">
                        <tbody>
                            <tr>
                                <th style="width: 250px;"><strong>{{ __('specialties.name') }}</strong></th>
                                <td>{{ $specialty->name }}</td>
                            </tr>
                            <tr>
                                <th><strong>{{ __('specialties.description') }}</strong></th>
                                <td>{{ $specialty->description ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th><strong>{{ __('specialties.status') }}</strong></th>
                                <td>
                                    <span class="badge {{ $specialty->is_active ? 'badge-success' : 'badge-danger' }}">
                                        {{ $specialty->is_active ? __('specialties.active') : __('specialties.inactive') }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th><strong>{{ __('admins.created_at') ?? 'تاريخ الإنشاء' }}</strong></th>
                                <td>{{ $specialty->created_at ? $specialty->created_at->format('Y-m-d H:i:s') : '-' }}</td>
                            </tr>
                            <tr>
                                <th><strong>{{ __('admins.updated_at') ?? 'تاريخ التحديث' }}</strong></th>
                                <td>{{ $specialty->updated_at ? $specialty->updated_at->format('Y-m-d H:i:s') : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

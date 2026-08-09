@extends('layouts.admin.app')
@section('title')
{{ __('admins.admins') }}
@endsection
@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-th-list"></i> {{ __('admins.admins') }} </h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"
                    title="{{ __('admins.home') }}"></a></li>
            @can('admins')
            <li class="breadcrumb-item active"><a href="{{ route('admin.admins.index') }}" title="{{ __('admins.admins') }}">{{ __('admins.admins') }}</a>
            </li>
            @endcan
        </ul>
    </div>
    @can('admins.create')
    <div>
        <a class="btn btn-primary btn-sm" href="{{ route('admin.admins.create') }}" title="{{ __('admins.create_new_admin') }}">{{ __('admins.create_new_admin') }}</a>
    </div>
    @endcan

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <table class="table table-hover table-bordered" id="sampleTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('admins.full_name') }}</th>
                                <th>{{ __('admins.email') }}</th>
                                <th>{{ __('admins.phone') }}</th>
                                <th>{{ __('admins.status') }}</th>
                                <th>{{ __('admins.actions') }}</th>

                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($admins as $admin)
                            <tr>

                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $admin->name }}</td>
                                <td>{{ $admin->email }}</td>
                                <td>{{ $admin->phone }}</td>
                                <td>{{ $admin->suspend == 1 ? __('admins.suspended') : __('admins.active') }}</td>
                                <td>
                                    @can('admins.edit')
                                    <a class="btn btn-sm btn-dark" href="{{ route('admin.admins.edit', $admin) }}"
                                        title="{{ __('admins.edit') }}">{{ __('admins.edit') }}</a>
                                    @endcan
                                    @can('admins.destroy')
                                    <form action="{{ route('admin.admins.destroy', $admin) }}" title="{{ __('admins.delete') }}" method="post"
                                        style="display: inline-block">
                                        @csrf
                                        @method('GET')
                                        <button type="submit" class="btn btn-danger delete btn-sm"><i
                                                class="fa fa-trash"></i>{{ __('admins.delete') }}</button>
                                    </form>
                                    @endcan

                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script type="text/javascript">
    $('#sampleTable').DataTable();
</script>
<!-- Google analytics script-->
<script type="text/javascript">
    if (document.location.hostname == 'pratikborsadiya.in') {
            (function(i, s, o, g, r, a, m) {
                i['GoogleAnalyticsObject'] = r;
                i[r] = i[r] || function() {
                    (i[r].q = i[r].q || []).push(arguments)
                }, i[r].l = 1 * new Date();
                a = s.createElement(o),
                    m = s.getElementsByTagName(o)[0];
                a.async = 1;
                a.src = g;
                m.parentNode.insertBefore(a, m)
            })(window, document, 'script', '//www.google-analytics.com/analytics.js', 'ga');
            ga('create', 'UA-72504830-1', 'auto');
            ga('send', 'pageview');
        }
</script>
@endpush

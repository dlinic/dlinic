@extends('layouts.admin.app')
@section('title', __('admin.account_deletion.title'))
@section('content')
<div class="app-title"><div><h1>{{ __('admin.account_deletion.header') }}</h1><p>{{ __('admin.account_deletion.subtitle') }}</p></div></div>
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<div class="tile">
    <form method="get" class="form-inline mb-3">
        <select name="status" class="form-control">
            <option value="">{{ __('admin.account_deletion.all_statuses') }}</option>
            @foreach(['pending'=>__('admin.account_deletion.status_pending'),'legal_hold'=>__('admin.account_deletion.status_legal_hold'),'completed'=>__('admin.account_deletion.status_completed'),'rejected'=>__('admin.account_deletion.status_rejected')] as $value=>$label)
                <option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary mr-2">{{ __('admin.account_deletion.filter_btn') }}</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>{{ __('admin.account_deletion.col_patient') }}</th>
                    <th>{{ __('admin.account_deletion.col_phone') }}</th>
                    <th>{{ __('admin.account_deletion.col_status') }}</th>
                    <th>{{ __('admin.account_deletion.col_requested_at') }}</th>
                    <th>{{ __('admin.account_deletion.col_action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $item)
                    @php
                        $isTerminal = in_array($item->status, ['completed', 'rejected'], true);
                    @endphp
                    <tr>
                        <td>{{ $item->patient_name }}</td>
                        <td dir="ltr">{{ $item->patient_phone }}</td>
                        <td>{{ ['pending'=>__('admin.account_deletion.status_pending'),'legal_hold'=>__('admin.account_deletion.status_legal_hold'),'completed'=>__('admin.account_deletion.status_completed'),'rejected'=>__('admin.account_deletion.status_rejected')][$item->status] ?? $item->status }}</td>
                        <td>{{ $item->created_at->format('Y-m-d H:i') }}</td>
                        <td>
                            @if($isTerminal)
                                <span class="badge badge-{{ $item->status === 'completed' ? 'success' : 'secondary' }}">
                                    {{ $item->status === 'completed' ? __('admin.account_deletion.closed_completed') : __('admin.account_deletion.closed_rejected') }}
                                </span>
                                @if($item->reviewed_at)
                                    <small class="text-muted d-block">{{ $item->reviewed_at->format('Y-m-d H:i') }}</small>
                                @endif
                                @if($item->admin_note)
                                    <small class="text-muted d-block">{{ $item->admin_note }}</small>
                                @endif
                            @else
                                @adminRoute('admin.account-deletion-requests.update')<form method="post" action="{{ route('admin.account-deletion-requests.update', ['id' => $item->id]) }}" class="d-flex">
                                    @csrf
                                    <input type="hidden" name="clinic_id" value="{{ $item->clinic_id }}">
                                    <input name="note" class="form-control" placeholder="{{ __('admin.account_deletion.note_placeholder') }}" value="{{ $item->admin_note }}">
                                    <select name="action" class="form-control mx-1">
                                        @if($item->status !== 'legal_hold')
                                            @can('admin.account-deletion-requests.hold')<option value="hold">{{ __('admin.account_deletion.action_hold') }}</option>@endcan
                                        @endif
                                        @can('admin.account-deletion-requests.complete')<option value="complete">{{ __('admin.account_deletion.action_complete') }}</option>@endcan
                                        @can('admin.account-deletion-requests.reject')<option value="reject">{{ __('admin.account_deletion.action_reject') }}</option>@endcan
                                    </select>
                                    <button class="btn btn-sm btn-primary" data-on-click="return confirm({{ Js::from((string) (__('admin.account_deletion.confirm_update'))) }})">{{ __('admin.account_deletion.execute_btn') }}</button>
                                </form>@endadminRoute
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">{{ __('admin.account_deletion.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
            <x-admin.table-skeleton :rows="6" :cols="5" />
        </table>
    </div>
    {{ $requests->links() }}
</div>
@endsection

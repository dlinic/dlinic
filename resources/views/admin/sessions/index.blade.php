@extends('layouts.admin.app')

@section('title', __('sessions.title'))

@section('content')
    <div class="tile">
        <h1 class="h4">{{ __('sessions.title') }}</h1>
        <p>{{ __('sessions.description') }}</p>
        <a href="{{ route('admin.profile.edit') }}">{{ __('auth.profile') }}</a>
        @if(\App\Support\AdminAccess::isRoot(auth('web')->user()))
            <a class="btn btn-link" data-admin-skeleton-trigger href="{{ route('admin.sessions.index', ['all' => ! $all]) }}">{{ $all ? __('sessions.mine') : __('sessions.all') }}</a>
        @endif
        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @error('current_password')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
        <form method="POST" action="{{ route('admin.sessions.others') }}" class="my-3">
            @csrf
            <label for="other-sessions-password">{{ __('sessions.password') }}</label>
            <input id="other-sessions-password" type="password" name="current_password" autocomplete="current-password" required>
            <button type="submit" class="btn btn-warning">{{ __('sessions.end_others') }}</button>
        </form>
        <div class="table-responsive">
            <table class="table">
                <thead><tr>
                    <th>{{ __('sessions.admin') }}</th><th>IP</th><th>{{ __('sessions.device') }}</th>
                    <th>{{ __('sessions.last_activity') }}</th><th>{{ __('sessions.action') }}</th>
                </tr></thead>
                <tbody>
                @forelse($sessions as $session)
                    <tr>
                        <td>{{ $session->name }} @if(hash_equals($currentHash, $session->token_hash))<span class="badge badge-primary">{{ __('sessions.current') }}</span>@endif</td>
                        <td dir="ltr">{{ $session->ip_address }}</td>
                        <td style="max-width: 360px; overflow-wrap: anywhere">{{ $session->user_agent }}</td>
                        <td>{{ $session->last_activity->format('Y-m-d H:i:s') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.sessions.destroy', $session->id) }}">
                                @csrf @method('DELETE')
                                <input type="password" name="current_password" aria-label="{{ __('sessions.password') }}" placeholder="{{ __('sessions.password') }}" autocomplete="current-password" required>
                                <button class="btn btn-danger btn-sm" type="submit">{{ __('sessions.end') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ __('sessions.empty') }}</td></tr>
                @endforelse
                </tbody>
                <x-admin.table-skeleton :rows="6" :cols="5" />
            </table>
        </div>
        {{ $sessions->links() }}
    </div>
@endsection

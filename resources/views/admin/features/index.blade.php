@extends('layouts.admin.app')

@section('title')
{{ __('features.features') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-cubes"></i> {{ __('features.features') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.features.index')<a href="{{ route('admin.features.index') }}">{{ __('features.features') }}</a>@endadminRoute</li>
        </ul>
    </div>

    {{-- تم إخفاء زر إضافة ميزة جديدة لأن الميزات مرتبطة برمجياً بالـ Middleware والـ Routes
    <div class="mb-3">
        @adminRoute('admin.features.create')<a class="btn btn-primary btn-sm" href="{{ route('admin.features.create') }}"><i class="fa fa-plus"></i> {{ __('features.create_new') }}</a>@endadminRoute
    </div>
    --}}

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.features.index')<form method="GET" action="{{ route('admin.features.index') }}">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>{{ __('features.name') }} / {{ __('features.key') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('features.search') }}..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ __('features.price_type') }}</label>
                        <select name="price_type" class="form-control form-control-sm">
                            <option value="">{{ __('features.all') }}</option>
                            <option value="monthly" {{ request('price_type') === 'monthly' ? 'selected' : '' }}>{{ __('features.monthly') }}</option>
                            <option value="one_time" {{ request('price_type') === 'one_time' ? 'selected' : '' }}>{{ __('features.one_time') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ __('features.status') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('features.all') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('features.active') }}</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('features.inactive') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm mr-2"><i class="fa fa-search"></i> {{ __('features.search') }}</button>
                        @adminRoute('admin.features.index')<a href="{{ route('admin.features.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm"><i class="fa fa-refresh"></i> {{ __('features.all') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Data Table Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered" id="featuresTable">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>{{ __('features.name') }}</th>
                                    <th>{{ __('features.key') }}</th>
                                    <th>{{ __('features.price') }}</th>
                                    <th>{{ __('features.price_type') }}</th>
                                    <th style="width: 150px;">{{ __('features.status') }}</th>
                                    <th style="width: 240px;">{{ __('features.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($features as $feature)
                                <tr>
                                    <td>{{ $loop->iteration + ($features->currentPage() - 1) * $features->perPage() }}</td>
                                    <td><strong>{{ $feature->name }}</strong></td>
                                    <td><code>{{ $feature->key }}</code></td>
                                    <td><strong>{{ number_format($feature->price, 2) }}</strong> {{ __('clinics.egp') }}</td>
                                    <td>
                                        <span class="badge {{ $feature->price_type === 'monthly' ? 'badge-info' : 'badge-warning' }}">
                                            {{ $feature->price_type === 'monthly' ? __('features.monthly') : __('features.one_time') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            @adminRoute('admin.features.toggle-status')<input type="checkbox" class="custom-control-input toggle-status"
                                                   id="statusSwitch-{{ $feature->key }}"
                                                   data-key="{{ $feature->key }}"
                                                   {{ $feature->is_active ? 'checked' : '' }}>@endadminRoute
                                            <label class="custom-control-label" for="statusSwitch-{{ $feature->key }}" style="cursor: pointer;">
                                                <span class="badge {{ $feature->is_active ? 'badge-success' : 'badge-danger' }}" id="statusBadge-{{ $feature->key }}">
                                                    {{ $feature->is_active ? __('features.active') : __('features.inactive') }}
                                                </span>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        @adminRoute('admin.features.show')<a class="btn btn-sm btn-info" href="{{ route('admin.features.show', $feature) }}" title="{{ __('features.show') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.features.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.features.edit', $feature) }}" title="{{ __('features.edit') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.features.destroy')<form action="{{ route('admin.features.destroy', $feature) }}" method="POST" class="delete-form d-inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="{{ __('features.delete') }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>@endadminRoute
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">{{ __('features.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="7" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $features->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        // Toggle status handler via AJAX
        $('.toggle-status').on('change', function() {
            var is_active = $(this).prop('checked') ? 1 : 0;
            var key = $(this).data('key');
            var url = "{{ route('admin.features.toggle-status', ':key') }}".replace(':key', key);
            var switchInput = $(this);
            var badge = $('#statusBadge-' + key);

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    is_active: is_active
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (data.is_active) {
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('features.active') }}");
                        } else {
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('features.inactive') }}");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        switchInput.prop('checked', !is_active);
                    }
                },
                error: function(xhr) {
                    switchInput.prop('checked', !is_active);
                    var errorMsg = xhr.responseJSON ? xhr.responseJSON.message : "{{ __('features.status_update_error') }}";
                    if (typeof toastr !== "undefined") {
                        toastr.error(errorMsg);
                    }
                }
            });
        });
    });
</script>
@endpush

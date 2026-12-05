@extends('layouts.admin.app')

@section('title')
{{ __('specialties.specialties') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-stethoscope"></i> {{ __('specialties.specialties') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.specialties.index')<a href="{{ route('admin.specialties.index') }}">{{ __('specialties.specialties') }}</a>@endadminRoute</li>
        </ul>
    </div>

    <div class="mb-3">
        @adminRoute('admin.specialties.create')<a class="btn btn-primary btn-sm" href="{{ route('admin.specialties.create') }}"><i class="fa fa-plus"></i> {{ __('specialties.create_new') }}</a>@endadminRoute
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.specialties.index')<form method="GET" action="{{ route('admin.specialties.index') }}">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label>{{ __('specialties.name') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('specialties.name') }}..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ __('specialties.status') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('specialties.all') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('specialties.active') }}</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('specialties.inactive') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm mr-2"><i class="fa fa-search"></i> {{ __('specialties.search') }}</button>
                        @adminRoute('admin.specialties.index')<a href="{{ route('admin.specialties.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm"><i class="fa fa-refresh"></i> {{ __('specialties.all') }}</a>@endadminRoute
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
                        <table class="table table-hover table-bordered" id="specialtiesTable">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>{{ __('specialties.name') }}</th>
                                    <th>{{ __('specialties.description') }}</th>
                                    <th style="width: 150px;">{{ __('specialties.status') }}</th>
                                    <th style="width: 200px;">{{ __('specialties.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($specialties as $specialty)
                                <tr>
                                    <td>{{ $loop->iteration + ($specialties->currentPage() - 1) * $specialties->perPage() }}</td>
                                    <td><strong>{{ $specialty->name }}</strong></td>
                                    <td>{{ Str::limit($specialty->description, 100, '...') ?: '-' }}</td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            @adminRoute('admin.specialties.toggle-status')<input type="checkbox" class="custom-control-input toggle-status"
                                                   id="statusSwitch-{{ $specialty->slug }}"
                                                   data-slug="{{ $specialty->slug }}"
                                                   {{ $specialty->is_active ? 'checked' : '' }}>@endadminRoute
                                            <label class="custom-control-label" for="statusSwitch-{{ $specialty->slug }}" style="cursor: pointer;">
                                                <span class="badge {{ $specialty->is_active ? 'badge-success' : 'badge-danger' }}" id="statusBadge-{{ $specialty->slug }}">
                                                    {{ $specialty->is_active ? __('specialties.active') : __('specialties.inactive') }}
                                                </span>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        @adminRoute('admin.specialties.show')<a class="btn btn-sm btn-info" href="{{ route('admin.specialties.show', $specialty) }}" title="{{ __('specialties.show_details') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.specialties.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.specialties.edit', $specialty) }}" title="{{ __('specialties.edit') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.specialties.destroy')<form action="{{ route('admin.specialties.destroy', $specialty) }}" method="POST" class="delete-form d-inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="{{ __('specialties.delete') }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>@endadminRoute
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">{{ __('specialties.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="5" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $specialties->links() }}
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
            var slug = $(this).data('slug');
            var url = "{{ route('admin.specialties.toggle-status', ':slug') }}".replace(':slug', slug);
            var switchInput = $(this);
            var badge = $('#statusBadge-' + slug);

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
                        // Update badge UI
                        if (data.is_active) {
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('specialties.active') }}");
                        } else {
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('specialties.inactive') }}");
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
                    var errorMsg = xhr.responseJSON ? xhr.responseJSON.message : "{{ __('specialties.status_update_error') }}";
                    if (typeof toastr !== "undefined") {
                        toastr.error(errorMsg);
                    }
                }
            });
        });
    });
</script>
@endpush

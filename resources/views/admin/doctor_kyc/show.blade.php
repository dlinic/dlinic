@extends('layouts.admin.app')

@section('title', __('admin.doctor_kyc.show_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-user-md"></i> {{ __('admin.doctor_kyc.show_header', ['name' => $doctor->name]) }}</h1>
            <p>{{ __('admin.doctor_kyc.show_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.doctor_kyc.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.doctor-kyc.index')<a href="{{ route('admin.doctor-kyc.index') }}">{{ __('admin.doctor_kyc.breadcrumb') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.doctor_kyc.show_breadcrumb') }}</li>
        </ul>
    </div>

    <div class="row">
        <!-- Left: Doctor Details Card -->
        <div class="col-md-5">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-info-circle"></i> {{ __('admin.doctor_kyc.personal_info_title') }}</h3>
                <div class="tile-body">
                    <div class="text-center mb-3">
                        <img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->name }}" width="90" height="90" loading="lazy" decoding="async" class="rounded-circle border" style="width: 90px; height: 90px; object-fit: cover;">
                        <h4 class="mt-2 mb-0 font-weight-bold">{{ $doctor->name }}</h4>
                        <span class="text-muted">{{ $doctor->title ?? __('admin.doctor_kyc.default_title') }} - {{ $doctor->specialty ?? __('admin.doctor_kyc.general_medicine') }}</span>
                    </div>

                    <table class="table table-bordered table-sm">
                        <tr>
                            <th class="bg-light" style="width: 40%;">{{ __('admin.doctor_kyc.col_clinic') }}</th>
                            <td><strong>{{ $doctor->clinic?->name ?? __('admin.doctor_kyc.unlinked_clinic') }}</strong></td>
                        </tr>
                        <tr>
                            <th class="bg-light">{{ __('admin.doctor_kyc.phone_label') }}</th>
                            <td dir="ltr" class="text-right">{{ $doctor->phone }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">{{ __('admin.doctor_kyc.email_label') }}</th>
                            <td dir="ltr" class="text-right">{{ $doctor->email ?? __('admin.doctor_kyc.not_available') }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">{{ __('admin.doctor_kyc.experience_label') }}</th>
                            <td>{{ $doctor->experience_years ? __('admin.doctor_kyc.experience_years', ['years' => $doctor->experience_years]) : __('admin.doctor_kyc.not_specified') }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">{{ __('admin.doctor_kyc.certificate_label') }}</th>
                            <td>{{ $doctor->featured_certificate ?? __('admin.doctor_kyc.not_specified') }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">{{ __('admin.doctor_kyc.current_status_label') }}</th>
                            <td>
                                @if($doctor->kyc_status === 'approved')
                                    <span class="badge badge-success"><i class="fa fa-check"></i> {{ __('admin.doctor_kyc.badge_approved') }}</span>
                                @elseif($doctor->kyc_status === 'rejected')
                                    <span class="badge badge-danger"><i class="fa fa-times"></i> {{ __('admin.doctor_kyc.badge_rejected') }}</span>
                                @else
                                    <span class="badge badge-warning text-dark"><i class="fa fa-clock-o"></i> {{ __('admin.doctor_kyc.awaiting_approval') }}</span>
                                @endif
                            </td>
                        </tr>
                        @if($doctor->kyc_notes)
                        <tr>
                            <th class="bg-light">{{ __('admin.doctor_kyc.notes_label') }}</th>
                            <td class="text-danger small">{{ $doctor->kyc_notes }}</td>
                        </tr>
                        @endif
                    </table>

                    @if($doctor->bio)
                        <div class="card p-2 bg-light border-0">
                            <small class="font-weight-bold text-muted mb-1">{{ __('admin.doctor_kyc.bio_label') }}</small>
                            <p class="mb-0 small">{{ $doctor->bio }}</p>
                        </div>
                    @endif
                </div>

                <div class="tile-footer d-flex justify-content-between pt-3">
                    @adminRoute('admin.doctor-kyc.approve')<form method="POST" action="{{ route('admin.doctor-kyc.approve', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]) }}" onsubmit="return confirm('{{ __('admin.doctor_kyc.approve_mobile_confirm') }}');">
                        @csrf
                        <input type="hidden" name="clinic_id" value="{{ $doctor->clinic_id }}">
                        <button type="submit" class="btn btn-success" {{ $doctor->kyc_status === 'approved' ? 'disabled' : '' }}>
                            <i class="fa fa-check-circle"></i> {{ __('admin.doctor_kyc.approve_now_btn') }}
                        </button>
                    </form>@endadminRoute

                    @adminRoute('admin.doctor-kyc.reject')<button type="button" class="btn btn-outline-danger" data-toggle="modal" data-target="#rejectModal">
                        <i class="fa fa-times-circle"></i> {{ __('admin.doctor_kyc.reject_with_reason_btn') }}
                    </button>@endadminRoute
                </div>
            </div>
        </div>

        <!-- Right: Verification Documents Preview -->
        <div class="col-md-7">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-file-text-o"></i> {{ __('admin.doctor_kyc.docs_title') }}</h3>
                <div class="tile-body">
                    <!-- Syndicate Card Document -->
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="font-weight-bold mb-0 text-primary">
                                <i class="fa fa-id-badge"></i> {{ __('admin.doctor_kyc.syndicate_card_title') }}
                            </h5>
                            <span>
                                {{ __('admin.doctor_kyc.syndicate_reg_no') }} <code>{{ $doctor->medical_syndicate_number ?? __('admin.doctor_kyc.not_entered') }}</code>
                            </span>
                        </div>
                        @if($doctor->syndicate_card_path)
                            @php
                                $syndicateDocUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id]);
                                $syndicateDownloadUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id, 'download' => 1]);
                                $syndicateIsPdf = str_ends_with(strtolower($doctor->syndicate_card_path), '.pdf');
                            @endphp
                            <div class="text-center p-2 bg-white rounded border">
                                @if($syndicateIsPdf)
                                    <div class="py-4">
                                        <i class="fa fa-file-pdf-o fa-3x text-danger mb-2"></i>
                                        <div>
                                            <a href="{{ $syndicateDocUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-external-link"></i> {{ __('admin.doctor_kyc.open_pdf') }}
                                            </a>
                                            <a href="{{ $syndicateDownloadUrl }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="fa fa-download"></i> {{ __('admin.doctor_kyc.download') }}
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $syndicateDocUrl }}" target="_blank" rel="noopener" class="d-flex align-items-center justify-content-center kyc-doc-image-frame" style="height: 220px;">
                                        <span class="kyc-doc-skeleton skeleton" aria-hidden="true"></span>
                                        <img src="{{ $syndicateDocUrl }}" alt="Syndicate Card" width="320" height="220" loading="lazy" decoding="async" class="kyc-doc-img" onload="this.classList.add('is-loaded'); if (this.previousElementSibling) { this.previousElementSibling.classList.add('is-skeleton-hidden'); }" onerror="this.classList.add('is-loaded'); if (this.previousElementSibling) { this.previousElementSibling.classList.add('is-skeleton-hidden'); }">
                                    </a>
                                    <div class="mt-1">
                                        <small class="text-muted"><i class="fa fa-search-plus"></i> {{ __('admin.doctor_kyc.click_to_zoom') }}</small>
                                        <span class="mx-1 text-muted">|</span>
                                        <a href="{{ $syndicateDownloadUrl }}" class="small text-secondary"><i class="fa fa-download"></i> {{ __('admin.doctor_kyc.download') }}</a>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-secondary text-center mb-0 small">
                                {{ __('admin.doctor_kyc.no_syndicate_uploaded') }}
                            </div>
                        @endif
                    </div>

                    <!-- Medical Practice License Document -->
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="font-weight-bold mb-0 text-primary">
                                <i class="fa fa-certificate"></i> {{ __('admin.doctor_kyc.medical_license_title') }}
                            </h5>
                            <span>
                                {{ __('admin.doctor_kyc.license_no') }} <code>{{ $doctor->medical_license_number ?? __('admin.doctor_kyc.not_entered') }}</code>
                            </span>
                        </div>
                        @if($doctor->medical_license_path)
                            @php
                                $licenseDocUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license', 'clinic_id' => $doctor->clinic_id]);
                                $licenseDownloadUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license', 'clinic_id' => $doctor->clinic_id, 'download' => 1]);
                                $licenseIsPdf = str_ends_with(strtolower($doctor->medical_license_path), '.pdf');
                            @endphp
                            <div class="text-center p-2 bg-white rounded border">
                                @if($licenseIsPdf)
                                    <div class="py-4">
                                        <i class="fa fa-file-pdf-o fa-3x text-danger mb-2"></i>
                                        <div>
                                            <a href="{{ $licenseDocUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-external-link"></i> {{ __('admin.doctor_kyc.open_pdf') }}
                                            </a>
                                            <a href="{{ $licenseDownloadUrl }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="fa fa-download"></i> {{ __('admin.doctor_kyc.download') }}
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $licenseDocUrl }}" target="_blank" rel="noopener" class="d-flex align-items-center justify-content-center kyc-doc-image-frame" style="height: 220px;">
                                        <span class="kyc-doc-skeleton skeleton" aria-hidden="true"></span>
                                        <img src="{{ $licenseDocUrl }}" alt="Medical License" width="320" height="220" loading="lazy" decoding="async" class="kyc-doc-img" onload="this.classList.add('is-loaded'); if (this.previousElementSibling) { this.previousElementSibling.classList.add('is-skeleton-hidden'); }" onerror="this.classList.add('is-loaded'); if (this.previousElementSibling) { this.previousElementSibling.classList.add('is-skeleton-hidden'); }">
                                    </a>
                                    <div class="mt-1">
                                        <small class="text-muted"><i class="fa fa-search-plus"></i> {{ __('admin.doctor_kyc.click_to_zoom') }}</small>
                                        <span class="mx-1 text-muted">|</span>
                                        <a href="{{ $licenseDownloadUrl }}" class="small text-secondary"><i class="fa fa-download"></i> {{ __('admin.doctor_kyc.download') }}</a>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-secondary text-center mb-0 small">
                                {{ __('admin.doctor_kyc.no_license_uploaded') }}
                            </div>
                        @endif
                    </div>

                    <!-- Facility License Document -->
                    <div class="border rounded p-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="font-weight-bold mb-0 text-primary">
                                <i class="fa fa-hospital-o"></i> {{ __('admin.doctor_kyc.facility_license_title') }}
                            </h5>
                        </div>
                        @if($doctor->facility_license_path)
                            @php
                                $facilityDocUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'facility', 'clinic_id' => $doctor->clinic_id]);
                                $facilityDownloadUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'facility', 'clinic_id' => $doctor->clinic_id, 'download' => 1]);
                                $facilityIsPdf = str_ends_with(strtolower($doctor->facility_license_path), '.pdf');
                            @endphp
                            <div class="text-center p-2 bg-white rounded border">
                                @if($facilityIsPdf)
                                    <div class="py-4">
                                        <i class="fa fa-file-pdf-o fa-3x text-danger mb-2"></i>
                                        <div>
                                            <a href="{{ $facilityDocUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-external-link"></i> {{ __('admin.doctor_kyc.open_pdf') }}
                                            </a>
                                            <a href="{{ $facilityDownloadUrl }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="fa fa-download"></i> {{ __('admin.doctor_kyc.download') }}
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $facilityDocUrl }}" target="_blank" rel="noopener" class="d-flex align-items-center justify-content-center kyc-doc-image-frame" style="height: 220px;">
                                        <span class="kyc-doc-skeleton skeleton" aria-hidden="true"></span>
                                        <img src="{{ $facilityDocUrl }}" alt="Facility License" width="320" height="220" loading="lazy" decoding="async" class="kyc-doc-img" onload="this.classList.add('is-loaded'); if (this.previousElementSibling) { this.previousElementSibling.classList.add('is-skeleton-hidden'); }" onerror="this.classList.add('is-loaded'); if (this.previousElementSibling) { this.previousElementSibling.classList.add('is-skeleton-hidden'); }">
                                    </a>
                                    <div class="mt-1">
                                        <small class="text-muted"><i class="fa fa-search-plus"></i> {{ __('admin.doctor_kyc.click_to_zoom') }}</small>
                                        <span class="mx-1 text-muted">|</span>
                                        <a href="{{ $facilityDownloadUrl }}" class="small text-secondary"><i class="fa fa-download"></i> {{ __('admin.doctor_kyc.download') }}</a>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-secondary text-center mb-0 small">
                                {{ __('admin.doctor_kyc.no_facility_uploaded') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Reason Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                @adminRoute('admin.doctor-kyc.reject')<form method="POST" action="{{ route('admin.doctor-kyc.reject', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]) }}">
                    @csrf
                    <input type="hidden" name="clinic_id" value="{{ $doctor->clinic_id }}">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="rejectModalLabel"><i class="fa fa-times-circle"></i> {{ __('admin.doctor_kyc.reject_modal_title') }}</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.doctor_kyc.reject_reason_label') }} <span class="text-danger">*</span></label>
                            <textarea name="reason" rows="4" class="form-control" placeholder="{{ __('admin.doctor_kyc.reject_reason_placeholder') }}" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('admin.doctor_kyc.cancel') }}</button>
                        <button type="submit" class="btn btn-danger"><i class="fa fa-send"></i> {{ __('admin.doctor_kyc.confirm_reject') }}</button>
                    </div>
                </form>@endadminRoute
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.kyc-doc-img').forEach(function(img) {
            if (img.complete) {
                img.classList.add('is-loaded');
                if (img.previousElementSibling && img.previousElementSibling.classList.contains('kyc-doc-skeleton')) {
                    img.previousElementSibling.classList.add('is-skeleton-hidden');
                }
            }
        });
    });
</script>
@endpush

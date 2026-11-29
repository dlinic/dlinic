@if(session('doctor_initial_credentials'))
    @php($creds = session('doctor_initial_credentials'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-success" role="alert" id="doctorCredentialsAlert">
        <div class="d-flex flex-wrap align-items-start justify-content-between" style="gap: 12px;">
            <div>
                <h5 class="alert-heading font-weight-bold mb-2">
                    <i class="fa fa-key"></i> {{ __('clinics.temp_credentials_title') }}
                </h5>
                <p class="mb-2">{{ __('clinics.temp_credentials_once_notice') }}</p>
                <div class="bg-white text-dark rounded p-3 border" style="max-width: 560px;">
                    <div class="mb-1"><strong>{{ __('clinics.name') }}:</strong> {{ $creds['clinic_name'] ?? '-' }}</div>
                    <div class="mb-1"><strong>{{ __('clinics.doctor_name') }}:</strong> {{ $creds['doctor_name'] ?? '-' }}</div>
                    <div class="mb-1"><strong>{{ __('clinics.doctor_phone') }}:</strong> <span dir="ltr">{{ $creds['doctor_phone'] ?? '-' }}</span></div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <strong>{{ __('clinics.temp_password_label') }}:</strong>
                        <code id="generatedDoctorTempPassword" class="px-2 py-1 bg-light border rounded font-weight-bold text-danger" style="font-size: 15px;" dir="ltr">{{ $creds['temporary_password'] ?? '' }}</code>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="(function(){ var el = document.getElementById('generatedDoctorTempPassword'); if (el && navigator.clipboard) { navigator.clipboard.writeText(el.textContent.trim()); } })()">
                            <i class="fa fa-copy"></i> {{ __('clinics.copy_btn') }}
                        </button>
                    </div>
                </div>
                <small class="d-block mt-2 text-dark">
                    <i class="fa fa-shield"></i>
                    {{ !empty($creds['dispatched']) ? __('clinics.temp_password_dispatched') : __('clinics.temp_password_manual_delivery') }}
                </small>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    </div>
@endif

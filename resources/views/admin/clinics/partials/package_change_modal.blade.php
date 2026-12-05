<!-- Package Change Preview Modal -->
<div class="modal fade" id="packageChangeModal" tabindex="-1" role="dialog" aria-labelledby="packageChangeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="packageChangeModalLabel"><i class="fa fa-cubes"></i> {{ __('clinics.change_package_title') }}<span id="modalClinicName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="packageChangeForm">
                    @csrf
                    <input type="hidden" id="modalClinicSlug" name="clinic_slug">

                    <div class="form-group">
                        <label for="selectNewPackage" class="font-weight-bold">{{ __('clinics.select_new_package') }}</label>
                        <select id="selectNewPackage" name="package_id" class="form-control" required>
                            <option value="">{{ __('clinics.select_new_package_placeholder') }}</option>
                            @foreach($packages as $package)
                                <option value="{{ $package->id }}">{{ $package->name }} ({{ number_format($package->price, 2) }} {{ __('clinics.egp') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- 3-Card Package Preview Skeleton -->
                    <div id="previewLoader" class="d-none my-3 admin-package-preview-skeleton" aria-hidden="true">
                        <span class="skeleton skeleton-text w-100 mb-3" style="height: 36px; border-radius: 10px;"></span>
                        @foreach(['border-success', 'border-info', 'border-danger'] as $cardBorder)
                            <div class="card mb-3 {{ $cardBorder }}">
                                <div class="card-header bg-light py-2">
                                    <span class="skeleton skeleton-text w-50" style="height: 16px;"></span>
                                </div>
                                <div class="card-body py-3">
                                    <span class="skeleton skeleton-text w-75 mb-2"></span>
                                    <span class="skeleton skeleton-text w-50"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Preview Container -->
                    <div id="previewContainer" class="d-none">
                        <div class="alert alert-info py-2 small">
                            <i class="fa fa-info-circle"></i> {{ __('clinics.package_invoice_warning') }}
                        </div>

                        <!-- 1. Features To Be Activated -->
                        <div class="card mb-3 border-success">
                            <div class="card-header bg-success text-white font-weight-bold py-2">
                                <i class="fa fa-plus-circle"></i> {{ __('clinics.new_features_activation') }}
                            </div>
                            <div class="card-body py-2">
                                <ul id="toBeActivatedList" class="mb-0 text-success font-weight-bold pl-3"></ul>
                            </div>
                        </div>

                        <!-- 2. Features Remaining Active -->
                        <div class="card mb-3 border-info">
                            <div class="card-header bg-info text-white font-weight-bold py-2">
                                <i class="fa fa-check-circle"></i> {{ __('clinics.existing_features_retained') }}
                            </div>
                            <div class="card-body py-2">
                                <ul id="toRemainActiveList" class="mb-0 text-info pl-3"></ul>
                            </div>
                        </div>

                        <!-- 3. Candidate Features for Disabling -->
                        <div class="card mb-3 border-danger">
                            <div class="card-header bg-danger text-white font-weight-bold py-2">
                                <i class="fa fa-exclamation-triangle"></i> {{ __('clinics.features_candidate_for_deactivation') }}
                            </div>
                            <div class="card-body py-2">
                                <p class="small text-muted mb-2">{{ __('clinics.addons_retained_warning') }}</p>
                                <div id="candidatesForDisablingContainer"></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('clinics.cancel') }}</button>
                <button type="button" id="confirmPackageChangeBtn" class="btn btn-warning font-weight-bold" disabled>
                    <i class="fa fa-check"></i> {{ __('clinics.confirm_apply_package') }}
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        var currentClinicSlug = '';
        var previewSequence = 0;
        var packageChangeInFlight = false;

        function renderFeatureDiffList($list, features, emptyText, emptyClass) {
            $list.empty();
            if (Array.isArray(features) && features.length > 0) {
                $.each(features, function(i, feat) {
                    var $li = $('<li>');
                    $li.append(document.createTextNode((feat && feat.name ? String(feat.name) : '') + ' ('));
                    $li.append($('<code>').text(feat && feat.key ? String(feat.key) : ''));
                    $li.append(document.createTextNode(')'));
                    $list.append($li);
                });
            } else {
                $list.append($('<li>').addClass(emptyClass).text(emptyText));
            }
        }

        function renderDisableCandidates($container, features) {
            $container.empty();
            if (Array.isArray(features) && features.length > 0) {
                var checkToDisableLabel = @json(__('clinics.check_to_disable_addon'));
                $.each(features, function(i, feat) {
                    var featId = parseInt(feat && feat.id, 10);
                    if (!Number.isInteger(featId) || featId <= 0) {
                        return;
                    }
                    var inputId = 'disableFeat-' + featId;
                    var $wrapper = $('<div class="custom-control custom-checkbox mb-1">');
                    var $checkbox = $('<input>', {
                        type: 'checkbox',
                        class: 'custom-control-input disable-feat-checkbox',
                        id: inputId,
                        name: 'disable_feature_ids[]',
                        value: featId,
                        checked: true
                    });
                    var $label = $('<label>', {
                        class: 'custom-control-label font-weight-bold text-danger',
                        'for': inputId
                    }).css('cursor', 'pointer');
                    $label.append(document.createTextNode((feat.name ? String(feat.name) : '') + ' ('));
                    $label.append($('<code>').text(feat.key ? String(feat.key) : ''));
                    $label.append(document.createTextNode(') - '));
                    $label.append($('<span class="text-secondary small">').text(checkToDisableLabel));
                    $wrapper.append($checkbox, $label);
                    $container.append($wrapper);
                });
            } else {
                var $emptyMsg = $('<p class="text-success mb-0 font-weight-bold">');
                $emptyMsg.append($('<i class="fa fa-check"></i>'));
                $emptyMsg.append(document.createTextNode(' ' + @json(__('clinics.no_candidate_features_deactivation'))));
                $container.append($emptyMsg);
            }
        }

        // Open Package Modal
        $('.open-package-modal').on('click', function() {
            previewSequence++;
            currentClinicSlug = $(this).data('slug');
            var clinicName = $(this).data('name');

            $('#modalClinicSlug').val(currentClinicSlug);
            $('#modalClinicName').text(clinicName);
            $('#selectNewPackage').val('');
            $('#previewContainer').addClass('d-none');
            $('#confirmPackageChangeBtn').prop('disabled', true);

            $('#packageChangeModal').modal('show');
        });

        // Package Selection Changed -> Preview Diff via AJAX
        $('#selectNewPackage').on('change', function() {
            var requestSequence = ++previewSequence;
            var packageId = $(this).val();
            var clinicSlug = currentClinicSlug;
            $('#confirmPackageChangeBtn').prop('disabled', true);
            if (!packageId) {
                $('#previewLoader').addClass('d-none');
                $('#previewContainer').addClass('d-none');
                $('#confirmPackageChangeBtn').prop('disabled', true);
                return;
            }

            $('#previewLoader').removeClass('d-none');
            $('#previewContainer').addClass('d-none');

            var previewUrl = "{{ route('admin.clinics.preview-package-change', ':slug') }}".replace(':slug', encodeURIComponent(currentClinicSlug));

            $.ajax({
                type: "POST",
                url: previewUrl,
                data: {
                    _token: "{{ csrf_token() }}",
                    package_id: packageId
                },
                success: function(res) {
                    if (requestSequence !== previewSequence || clinicSlug !== currentClinicSlug) return;
                    $('#previewLoader').addClass('d-none');
                    if (res.success) {
                        renderFeatureDiffList(
                            $('#toBeActivatedList'),
                            res.to_be_activated,
                            @json(__('clinics.no_new_features_added')),
                            'text-muted font-weight-normal'
                        );
                        renderFeatureDiffList(
                            $('#toRemainActiveList'),
                            res.to_remain_active,
                            @json(__('clinics.no_common_features')),
                            'text-muted'
                        );
                        renderDisableCandidates(
                            $('#candidatesForDisablingContainer'),
                            res.candidates_for_disabling
                        );

                        $('#previewContainer').removeClass('d-none');
                        $('#confirmPackageChangeBtn').prop('disabled', false);
                    }
                },
                error: function() {
                    if (requestSequence !== previewSequence || clinicSlug !== currentClinicSlug) return;
                    $('#previewLoader').addClass('d-none');
                    if (typeof toastr !== "undefined") {
                        toastr.error(@json(__('clinics.package_preview_error')));
                    }
                }
            });
        });

        $('#packageChangeModal').on('hidden.bs.modal', function() {
            previewSequence++;
            $('#previewLoader').addClass('d-none');
            $('#confirmPackageChangeBtn').prop('disabled', true);
        });

        // Confirm Package Change
        $('#confirmPackageChangeBtn').on('click', function() {
            var button = $(this);
            if (button.prop('disabled') || packageChangeInFlight) return;
            var packageId = $('#selectNewPackage').val();
            if (!packageId) return;
            packageChangeInFlight = true;
            button.prop('disabled', true);
            $('#selectNewPackage').prop('disabled', true);
            var submittedClinic = currentClinicSlug;

            var disableFeatureIds = [];
            $('.disable-feat-checkbox:checked').each(function() {
                disableFeatureIds.push($(this).val());
            });

            var confirmUrl = "{{ route('admin.clinics.change-package', ':slug') }}".replace(':slug', encodeURIComponent(currentClinicSlug));

            $.ajax({
                type: "POST",
                url: confirmUrl,
                data: {
                    _token: "{{ csrf_token() }}",
                    package_id: packageId,
                    disable_feature_ids: disableFeatureIds
                },
                success: function(res) {
                    if (res.success) {
                        $('#packageChangeModal').modal('hide');
                        if (typeof toastr !== "undefined") {
                            toastr.success(res.message);
                        }
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        packageChangeInFlight = false;
                        $('#selectNewPackage').prop('disabled', false);
                        if (submittedClinic === currentClinicSlug && $('#selectNewPackage').val() === packageId) button.prop('disabled', false);
                    }
                },
                error: function() {
                    packageChangeInFlight = false;
                    $('#selectNewPackage').prop('disabled', false);
                    if (submittedClinic === currentClinicSlug && $('#selectNewPackage').val() === packageId) button.prop('disabled', false);
                    if (typeof toastr !== "undefined") {
                        toastr.error(@json(__('clinics.package_change_error')));
                    }
                }
            });
        });
    });
</script>
@endpush

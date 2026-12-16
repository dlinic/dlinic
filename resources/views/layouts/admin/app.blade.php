<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title') @yield('title') | {{ __('auth.app_name') }} @else {{ __('auth.app_name') }} - Care Closer To You @endif</title>

    <!-- Meta & Open Graph -->
    <meta name="description" content="{{ __('admin.meta_description') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Dlinic Platform">
    <meta property="og:title" content="Dlinic - Care Closer To You">
    <meta property="og:description" content="{{ __('admin.meta_description') }}">
    <meta property="og:image" content="{{ asset('images/dlinic/og-image.jpg') }}">

    <!-- Dlinic Favicon Suite -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/dlinic/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/dlinic/favicon-180x180.png') }}">
    <link rel="shortcut icon" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <!-- Main CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.min.css') }}?v={{ file_exists(public_path('admin/css/main.min.css')) ? filemtime(public_path('admin/css/main.min.css')) : '1' }}">

    <!-- Google Fonts: Cairo (Arabic) & Plus Jakarta Sans (English/Latin) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('vendor/flasher/toastr.min.css') }}">

    <link rel="stylesheet" href="{{ asset('admin/css/custom.min.css') }}?v={{ file_exists(public_path('admin/css/custom.min.css')) ? filemtime(public_path('admin/css/custom.min.css')) : '1' }}">

    <!-- Google Material Symbols Outlined (Modern Icons) -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">

    <!-- Font-icon css (Legacy fallback) -->
    <link rel="stylesheet" type="text/css"
        href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css"
        integrity="sha384-wvfXpqpZZVQGK6TAh5PVlGOfQNHSoD2xbE+QkPxCAFlNEevoEH3Sl0sibVcOQVnN"
        crossorigin="anonymous">

    @php
        $reverbEnabled = config('broadcasting.default') === 'reverb'
            && filled(config('broadcasting.connections.reverb.key'));
    @endphp
    <!-- Laravel Config for Echo & WebSockets -->
    <script nonce="{{ $cspNonce ?? '' }}">
        window.Laravel = {
            csrfToken: '{{ csrf_token() }}',
            authEndpoint: '{{ url('/broadcasting/auth') }}',
            adminId: {{ (int) (auth('web')->id() ?? 0) }},
            echoEnabled: {{ $reverbEnabled ? 'true' : 'false' }}
        };
    </script>
    @if($reverbEnabled)
        @vite(['resources/js/echo.js'])
    @endif
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>

<body class="app sidebar-mini {{ app()->getLocale() == 'ar' ? 'rtl' : '' }}">


    @include('layouts.admin._header')

    @include('layouts.admin._aside')

    {{-- Add/edit screens get a narrower, form-friendly layout (admin/css/custom.css → "Form pages"). --}}
    <main class="app-content {{ request()->routeIs('admin.*.create', 'admin.*.edit') ? 'admin-form-page' : '' }}">

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')

        <div class="modal fade general-modal" id="add-brand" aria-labelledby="add-brand" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel"></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">

                    </div>

                </div>
            </div>
        </div>

        <!-- Global Delete Confirmation Modal -->
        <div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content text-center">
                    <div class="modal-header border-0 pb-0 justify-content-end">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body pt-0 pb-4 px-4 text-center">
                        <div class="delete-modal-icon-badge mb-3">
                            <span class="material-symbols-outlined text-danger delete-modal-icon">delete_forever</span>
                        </div>
                        <h4 class="font-weight-bold mb-2 text-dark">{{ __('admins.confirm_delete') }}</h4>
                        <p class="text-secondary mb-2">{{ __('admins.delete_confirm_msg') }}</p>
                        <p class="text-muted small mb-0">{{ __('admins.delete_warning_msg') }}</p>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 justify-content-center bg-transparent gap-3">
                        <button type="button" class="btn btn-secondary px-4 py-2" data-dismiss="modal">
                            <span class="material-symbols-outlined sm">close</span> {{ __('admins.cancel') }}
                        </button>
                        <button type="button" class="btn btn-danger px-4 py-2" id="confirmDeleteBtn">
                            <span class="material-symbols-outlined sm">delete</span> {{ __('admins.delete') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </main><!-- end of main -->


    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/jquery-3.7.1.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('vendor/flasher/toastr.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/popper.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/bootstrap.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/main.js') }}"></script>
    <!-- The javascript plugin to display page loading on top-->
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/plugins/pace.min.js') }}"></script>

    @stack('plugin_scripts')

    <!-- Global Delete Handler Script -->
    <script type="text/javascript" nonce="{{ $cspNonce ?? '' }}">
        $(document).ready(function() {
            $(document).on('submit', '.app-content form, .modal form', function(event) {
                if (event.isDefaultPrevented()) return;
                var form = $(this);
                var method = String(form.attr('method') || 'GET').toUpperCase();
                if (method === 'GET' || form.is('[data-allow-resubmit]') || form.attr('target') === '_blank') {
                    return;
                }
                if (form.data('submitting')) {
                    event.preventDefault();
                    return;
                }
                form.data('submitting', true);
                form.find(':submit').prop('disabled', true);
            });
            $(window).on('pageshow', function(event) {
                if (event.originalEvent && event.originalEvent.persisted) {
                    $('.app-content form, .modal form').removeData('submitting').find(':submit').prop('disabled', false);
                }
            });
            let deleteFormToSubmit = null;

            function openDeleteModal(form) {
                deleteFormToSubmit = form;
                var $modal = $('#deleteConfirmModal');
                if (typeof $.fn.modal === 'function') {
                    $modal.modal('show');
                } else {
                    $modal.addClass('show').css('display', 'block').removeAttr('aria-hidden');
                    if ($('.delete-modal-backdrop').length === 0 && $('.modal-backdrop').length === 0) {
                        $('body').append('<div class="delete-modal-backdrop modal-backdrop fade show"></div>');
                    }
                }
            }

            function closeDeleteModal() {
                deleteFormToSubmit = null;
                var $modal = $('#deleteConfirmModal');
                if (typeof $.fn.modal === 'function') {
                    try { $modal.modal('hide'); } catch(err) {}
                }
                $modal.removeClass('show').css('display', 'none').attr('aria-hidden', 'true');
                $('.delete-modal-backdrop').remove();
            }

            $(document).on('click', '#deleteConfirmModal [data-dismiss="modal"]', function() {
                closeDeleteModal();
            });

            $(document).on('click', '.delete, .delete-btn, form.delete-form button[type="submit"], form.delete button[type="submit"]', function(e) {
                let form = $(this).closest('form');
                if (form.length > 0) {
                    if (form.data('confirmed')) {
                        return true;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    openDeleteModal(form);
                }
            });

            $(document).on('submit', '.delete-form, form.delete', function(e) {
                if ($(this).data('confirmed')) {
                    return true;
                }
                e.preventDefault();
                openDeleteModal($(this));
            });

            $('#confirmDeleteBtn').on('click', function() {
                if (deleteFormToSubmit) {
                    deleteFormToSubmit.data('confirmed', true);
                    deleteFormToSubmit.submit();
                    closeDeleteModal();
                }
            });
        });

        window.AdminSkeleton = (function() {
            function getRoot(scope) {
                return scope ? $(scope) : $(document);
            }

            function showTableSkeletons(scope) {
                var $root = getRoot(scope);
                $root.find('tbody.admin-table-skeleton').each(function() {
                    var $skeletonBody = $(this);
                    var $table = $skeletonBody.closest('table');
                    $table.find('tbody').not($skeletonBody).addClass('is-skeleton-hidden');
                    $skeletonBody.removeClass('is-skeleton-hidden d-none');
                });
                $root.find('#notificationsStream').addClass('is-skeleton-hidden');
                $root.find('#notificationsStreamSkeleton').removeClass('is-skeleton-hidden d-none');
            }

            function showKpiSkeletons(scope) {
                var $root = getRoot(scope);
                $root.find('[data-admin-kpi-real]').addClass('is-skeleton-hidden');
                $root.find('.admin-skeleton-card').removeClass('is-skeleton-hidden d-none');
            }

            function showAll(scope) {
                showTableSkeletons(scope);
                showKpiSkeletons(scope);
            }

            function reset(scope) {
                var $root = getRoot(scope);
                $root.find('tbody.admin-table-skeleton:not([data-skeleton-persist="true"])').each(function() {
                    var $skeletonBody = $(this);
                    var $table = $skeletonBody.closest('table');
                    $skeletonBody.addClass('is-skeleton-hidden');
                    $table.find('tbody').not($skeletonBody).removeClass('is-skeleton-hidden');
                });
                $root.find('[data-admin-kpi-real]:not([data-skeleton-persist="true"])').removeClass('is-skeleton-hidden');
                $root.find('.admin-skeleton-card:not([data-skeleton-persist="true"])').addClass('is-skeleton-hidden');
                $root.find('#notificationsStream').removeClass('is-skeleton-hidden');
                $root.find('#notificationsStreamSkeleton').addClass('is-skeleton-hidden');
            }

            return {
                showTableSkeletons: showTableSkeletons,
                showKpiSkeletons: showKpiSkeletons,
                showAll: showAll,
                reset: reset
            };
        })();

        $(document).ready(function() {
            $(document).on('submit', '.app-content form[method="get"], .app-content form[method="GET"]', function(event) {
                if (event.isDefaultPrevented()) return;
                if ($(this).attr('target') === '_blank' || $(this).is('[data-no-skeleton]')) return;
                window.AdminSkeleton.showAll();
            });

            $(document).on('click', '.app-content .pagination a.page-link, .app-content a[data-admin-skeleton-trigger], .app-content .nav-tabs a.nav-link[href]:not([data-toggle="tab"])', function(event) {
                if (event.isDefaultPrevented()) return;
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.which === 2) return;
                var href = $(this).attr('href');
                if (!href || href === '#' || href.indexOf('javascript:') === 0 || $(this).attr('target') === '_blank') return;
                window.AdminSkeleton.showAll();
            });

            $(window).on('pageshow', function() {
                window.AdminSkeleton.reset();
            });
        });
    </script>

    @stack('scripts')

    <script type="text/javascript" nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('error', function(e) {
            var img = e.target;
            if (img && img.tagName === 'IMG' && img.dataset.fallbackSrc && !img.dataset.fallbackApplied) {
                img.dataset.fallbackApplied = '1';
                img.src = img.dataset.fallbackSrc;
            }
        }, true);
    </script>

<script nonce="{{ $cspNonce ?? '' }}">
    // A field label cut short with "…" (one line per label, see custom.css) shows its full text on hover.
    (function () {
        var mark = function () {
            document.querySelectorAll('.app-content .form-group > label, .app-content .form-group > .control-label').forEach(function (label) {
                if (label.scrollWidth > label.clientWidth + 1) {
                    if (!label.title) label.title = label.textContent.replace(/\s+/g, ' ').trim();
                }
            });
        };
        // Every saving form uses one grid: rows made only of fields join it (see custom.css).
        var grid = function () {
            document.querySelectorAll('.app-content form').forEach(function (form) {
                if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
                form.querySelectorAll('.row, .form-row').forEach(function (row) {
                    var kids = Array.prototype.filter.call(row.children, function (k) {
                        return ['SCRIPT', 'TEMPLATE', 'STYLE'].indexOf(k.tagName) === -1
                            && !(k.tagName === 'INPUT' && k.type === 'hidden');
                    });
                    var allFields = kids.length > 0 && kids.every(function (k) {
                        return k.classList.contains('form-group') && /(^|\s)col(-|\s|$)/.test(k.className);
                    });
                    if (!allFields) return;
                    row.classList.add('dl-field-row');
                    row.parentElement.classList.add('dl-field-grid');
                    kids.forEach(function (k) {
                        var size = k.className.match(/col-(?:md|lg|xl)-(\d+)/);
                        var wide = size ? size[1] === '12' : /(^|\s)col-(sm-)?12(\s|$)/.test(k.className);
                        if (wide || k.querySelector('textarea, table, .note-editor, .ql-editor')) k.classList.add('dl-field-wide');
                    });
                });
            });
        };
        grid();
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mark); else mark();
        window.addEventListener('resize', function () { clearTimeout(window.__dlinicLabelT); window.__dlinicLabelT = setTimeout(mark, 200); });
    })();
</script>
</body>

</html>

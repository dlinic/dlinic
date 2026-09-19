<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title') @yield('title') | {{ __('auth.app_name') }} @else {{ __('auth.app_name') }} - Care Closer To You @endif</title>

    <!-- Meta & Open Graph -->
    <meta name="description" content="Dlinic - Care Closer To You | المنصة السحابية المتكاملة لإدارة العيادات الطبية والمنظومة الصحية">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Dlinic Platform">
    <meta property="og:title" content="Dlinic - Care Closer To You">
    <meta property="og:description" content="المنصة السحابية المتكاملة لإدارة العيادات الطبية والمنظومة الصحية">
    <meta property="og:image" content="{{ asset('images/dlinic/Dlinic_Logo_Transparent.png') }}">

    <!-- Dlinic Favicon Suite -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/dlinic/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/dlinic/favicon-180x180.png') }}">
    <link rel="shortcut icon" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <!-- Main CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.css') }}?v=1">

    <!-- Google Fonts: Cairo (Arabic) & Plus Jakarta Sans (English/Latin) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (app()->getLocale() == 'ar')
        <style>
            .breadcrumb-item+.breadcrumb-item {
                padding-left: .5rem;
            }

            .breadcrumb-item+.breadcrumb-item::before {
                padding-left: .5rem;
            }

            div.dataTables_wrapper div.dataTables_paginate ul.pagination {
                margin: 2px 2px;
            }
        </style>
    @endif

    {{-- jquery --}}
    <script src="{{ asset('admin/js/jquery-3.2.1.min.js') }}"></script>

    <link rel="stylesheet" href="{{ asset('admin/css/custom.css') }}?v={{ time() }}">


    <style>
        .loader {
            -webkit-animation: spin 2s linear infinite;
            /* Safari */
            animation: spin 2s linear infinite;
        }

        .loader-sm {
            border: 5px solid #f3f3f3;
            border-radius: 50%;
            border-top: 5px solid #1E6BFF;
            width: 40px;
            height: 40px;
        }

        .loader-md {
            border: 8px solid #f3f3f3;
            border-radius: 50%;
            border-top: 8px solid #1E6BFF;
            width: 90px;
            height: 90px;
        }

        /* Safari */
        @-webkit-keyframes spin {
            0% {
                -webkit-transform: rotate(0deg);
            }

            100% {
                -webkit-transform: rotate(360deg);
            }
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>

    <!-- Google Material Symbols Outlined (Modern Icons) -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">

    <!-- Font-icon css (Legacy fallback) -->
    <link rel="stylesheet" type="text/css"
        href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">

    <!-- Laravel Config for Echo & WebSockets -->
    <script>
        window.Laravel = {
            csrfToken: '{{ csrf_token() }}',
            authEndpoint: '{{ url('/broadcasting/auth') }}',
            adminId: {{ (int) (auth('web')->id() ?? 0) }}
        };
    </script>
    @vite(['resources/js/echo.js'])
</head>

<body class="app sidebar-mini {{ app()->getLocale() == 'ar' ? 'rtl' : '' }}">


    @include('layouts.admin._header')

    @include('layouts.admin._aside')

    <main class="app-content">

        {{--  @include('admin.partials.success')
        @include('admin.partials.error')  --}}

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
                            <span class="material-symbols-outlined" style="font-size: 38px; color: #DC2626;">delete_forever</span>
                        </div>
                        <h4 class="font-weight-bold mb-2 text-dark" style="font-size: 1.25rem;">{{ __('admins.confirm_delete') }}</h4>
                        <p class="text-secondary mb-2" style="font-size: 14px;">{{ __('admins.delete_confirm_msg') }}</p>
                        <p class="text-muted small mb-0">{{ __('admins.delete_warning_msg') }}</p>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 justify-content-center" style="gap: 12px; background: transparent;">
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


    <script src="{{ asset('admin/js/popper.min.js') }}"></script>
    <script src="{{ asset('admin/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('admin/js/main.js') }}"></script>
    <!-- The javascript plugin to display page loading on top-->
    <script src="{{ asset('admin/js/plugins/pace.min.js') }}"></script>
    <!-- Page specific javascripts-->
    <script type="text/javascript" src="{{ asset('admin/js/plugins/chart.js') }}"></script>

    <!-- Data table plugin-->
    <script type="text/javascript" src="{{ asset('admin/js/plugins/jquery.dataTables.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('admin/js/plugins/dataTables.bootstrap.min.js') }}"></script>
    <script src="https://cdn.datatables.net/select/1.3.1/js/dataTables.select.min.js"></script>

    {{-- ckeditor --}}
    <script src="https://cdn.ckeditor.com/ckeditor5/37.1.0/classic/ckeditor.js"></script>

    <!-- Global Delete Handler Script -->
    <script type="text/javascript">
        $(document).ready(function() {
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
    </script>

    @stack('scripts')

</body>

</html>

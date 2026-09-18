<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta name="description"
        content="Vali is a responsive and free admin theme built with Bootstrap 4, SASS and PUG.js. It's fully customizable and modular.">
    <!-- Twitter meta-->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:site" content="@pratikborsadiya">
    <meta property="twitter:creator" content="@pratikborsadiya">
    <!-- Open Graph Meta-->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Vali Admin">
    <meta property="og:title" content="Vali - Free Bootstrap 4 admin theme">
    <meta property="og:url" content="http://pratikborsadiya.in/blog/vali-admin">
    <meta property="og:image" content="http://pratikborsadiya.in/blog/vali-admin/hero-social.png">
    <meta property="og:description"
        content="Vali is a responsive and free admin theme built with Bootstrap 4, SASS and PUG.js. It's fully customizable and modular.">
    <title>
        {{ __('auth.app_name') }} -
        @yield('title')
    </title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Main CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.css') }}?v=1">

    @if (app()->getLocale() == 'ar')
        {{-- google font --}}
        <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Cairo:400,600&display=swap">

        <style>
            body {
                font-family: 'cairo', 'sans-serif';
            }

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
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteConfirmModalLabel">
                            <i class="fa fa-exclamation-triangle mr-1 ml-1"></i> {{ __('admins.confirm_delete') }}
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <i class="fa fa-trash fa-3x text-danger mb-3"></i>
                        <h5 class="mb-2">{{ __('admins.delete_confirm_msg') }}</h5>
                        <p class="text-muted small mb-0">{{ __('admins.delete_warning_msg') }}</p>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">
                            <i class="fa fa-times mr-1 ml-1"></i> {{ __('admins.cancel') }}
                        </button>
                        <button type="button" class="btn btn-danger px-4" id="confirmDeleteBtn">
                            <i class="fa fa-trash mr-1 ml-1"></i> {{ __('admins.delete') }}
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
